# Password renewal

A password has to be renewed when it gets too old, or when the app forces every user to renew it, for example after a data breach. Either way the password **expires on a date**: from that date on the login is refused until the password is renewed. What an app chooses is how long before that date it starts warning the user: the **warning period**. Renewing is a dedicated flow: the user gives the current password and the new one.

The date is the user's `passwordExpiresAt`. The state machine `shq_users_password_renewal`, which the bundle adds to the framework's configuration by itself, records why the password is to renew.

| Place | Meaning |
|---|---|
| `valid` | The password is valid until its expiry, if it has one. A new user starts here. |
| `expired` | The password reached its expiry: `shq:user:password:expire` records it. |
| `renewal_forced` | The app asked every user to renew the password. |

| Transition | From | To |
|---|---|---|
| `expire` | `valid` | `expired` |
| `force_renewal` | `valid`, `expired` | `renewal_forced` |
| `renew` | `expired`, `renewal_forced` | `valid` |

The names are constants of `SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal`.

## The user

The user implements `HasPasswordRenewalInterface` and uses `HasPasswordRenewalTrait`, which maps three columns: the state (`passwordRenewalState`), when the password was set or last changed (`passwordChangedAt`), and when it expires (`passwordExpiresAt`). See [The user entity](user-entity.md).

The bundle's [hashing listener](password.md#hashing) records both dates every time it hashes a new password: `passwordChangedAt` is now, `passwordExpiresAt` is now plus `max_age`, or none without it.

## When a password expires

```yaml
# config/packages/shq_users.yaml
shq_users:
    password:
        max_age: '90 days'
        warning_period: '14 days'
```

- A password expires `max_age` after it was set. Without `max_age` it never expires.
- Within the `warning_period` before its expiry, the user still logs in and is warned (see [The login](#the-login)). Without `warning_period` the user is not warned before the login is refused.

The expiry is written on the user when the password changes, so a new `max_age` applies from the next change of each password. To apply it at once, recompute the expiries:

```
bin/console shq:user:password:expire --recompute
```

The login is refused from the expiry on whether or not anything runs. `shq:user:password:expire`, run from a cron, also records it on the user, moving the passwords whose expiry came to `expired`, and with `--notify` asks the app to tell them:

```
0 3 * * * cd /srv/app && bin/console shq:user:password:expire --notify
```

## Forcing the renewal for everybody

```console
$ bin/console shq:user:password:force-renew --notify

 [OK] 1250 users have to renew their password.
```

Without `--at` the passwords expire now: from now on nobody logs in until the password is renewed. With `--at` (`--at="+7 days"`, `--at=2027-01-31`) they expire on that date, and until then every user is warned at login, whatever the `warning_period`. See [Commands](commands.md) for every option.

## From code

`PasswordRenewalManager` does the same work and never flushes; `PasswordExpiryPolicy` answers the questions about dates and changes nothing.

| Method | What it does |
|---|---|
| `PasswordRenewalManager::findOutdated()` | The users whose password is still `valid` although its expiry came. |
| `findForceable()`, `findValid()` | The users whose renewal is not forced yet; the valid ones. |
| `canExpire($user)`, `expire($user)`, `expireOutdated()` | Records that the password expired; for every password whose expiry came. |
| `canForceRenewal($user)`, `forceRenewal($user, $at)`, `forceRenewalOfAll($at)` | Forces the renewal, the password expiring at `$at` (a `DateTimeImmutable`), now when null. |
| `recomputeExpiry($user)`, `recomputeExpiries()` | Sets the expiry of a valid password from the current `max_age`. |
| `markChanged($user)` | Records that the password changed now and sets its expiry: the hashing listener calls it. |
| `expireWhenOutdated($user)` | Records that the password expired only when it is still valid and its expiry came; whether it did. |
| `recordRenewalRequest($user)` | Records in the log of the [Notifications](notifications.md) the email that asks for the renewal: null without the log. |
| `dispatchRenewalRequest($user, $notification, $locale, $url)` | Dispatches `PasswordRenewalRequestedEvent`: to call once the app saved. |
| `canRenew($user)`, `renew($user, $current, $new)` | The dedicated renewal flow, below. |
| `markRenewed($user)` | Makes the password valid again whatever the flow that set the new one. |
| `PasswordExpiryPolicy::calculateExpiresAt($changedAt)` | When a password set then expires. |
| `isExpired($user, $now)`, `isInWarningPeriod($user, $now)` | Whether the login is refused; whether the user is to be warned. |

## The login

`UserPasswordRenewalStatusChecker` decides what happens at login to a user whose password is about to expire or expired:

- within the warning period, or before the date of a forced renewal, the user logs in, and the checker dispatches `PasswordRenewalPendingEvent`, with the reason (`expired` for a password getting too old, `renewal_forced`) and the date it expires, so the app can tell the user;
- from the expiry on, the login is refused with `PasswordExpired` or `PasswordRenewalForced`, so the app knows which one and can lead the user to the renewal.

The bundle puts it on no firewall: set it as the other checkers, see [Activation](activation.md#refusing-the-login-of-a-deactivated-user).

```php
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalPendingEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Keeps the reason and the expiry for the response of the login, for the frontend to show a banner.
#[AsEventListener]
final class TellThePasswordIsToRenew
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function __invoke(PasswordRenewalPendingEvent $event): void
    {
        $this->requestStack->getCurrentRequest()?->attributes->set('password_renewal', [
            'reason'     => $event->getReason(),
            'expires_at' => $event->getExpiresAt()?->format(\DATE_ATOM),
        ]);
    }
}
```

## Renewing the password

The user proves who it is with the current password and gives the new one. The flow works also when the login is refused, because it does not need a session.

```php
#[Route('/password/renew', methods: ['POST'])]
public function renew(Request $request): Response
{
    $user = $this->usersManager->load($request->getPayload()->getString('email'));
    if ( ! $user instanceof User) {
        throw $this->createNotFoundException();
    }

    try {
        $this->passwordRenewalManager->renew($user, $request->getPayload()->getString('current'), $request->getPayload()->getString('new'));
    } catch (CurrentPasswordInvalid) {
        return new JsonResponse(['error' => 'current_password_invalid'], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    // The flush hashes the new password and records when it changed.
    $this->entityManager->flush();

    return new JsonResponse(null, Response::HTTP_NO_CONTENT);
}
```

A password set through the [password reset](password-reset.md) makes the password valid too: the reset calls `markRenewed()`.

## The email

The bundle never sends emails: every app sends them its own way. With `--notify` the commands dispatch `PasswordRenewalRequestedEvent` for each user, with the locale and the URL of the options, and the app writes to the address it chooses — a user can have more than one.

The commands act on one user at a time: they change it, record the email in the log of the [Notifications](notifications.md) when the app keeps it, save, and dispatch its event before they touch the next, while a progress bar shows how many are done. It is slower than saving everybody at once, and safer: an interruption can cost the email of the user at hand alone, and running the command again reaches all the others.

`PasswordRenewalEmailFactory::create($user, $email, $locale, $url, $notification)` can write the email for it: a Symfony `TemplatedEmail` addressed to `$email`, that says why the password is to renew, until when the user still logs in, when the password did not expire yet, and where to renew it, in the locale asked, with no sender. The app adds the sender and sends it, or ignores the factory. The bundle registers it only when `symfony/twig-bridge` and `symfony/mime` are installed.

```php
use SerendipityHQ\Bundle\UsersBundle\Email\PasswordRenewalEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalRequestedEvent;

#[AsEventListener]
final class SendPasswordRenewalEmail
{
    public function __construct(
        private readonly PasswordRenewalEmailFactory $emailFactory,
        private readonly MailerInterface $mailer,
    ) {
    }

    public function __invoke(PasswordRenewalRequestedEvent $event): void
    {
        $user  = $event->getUserWithPasswordRenewal();
        $email = $this->emailFactory->create($user, $user->getEmail(), $event->getLocale(), $event->getRenewalUrl(), $event->getNotification());

        $this->mailer->send($email->from('noreply@acme.example'));
    }
}
```

The text part and the HTML part come from Twig templates the configuration can replace, each optional: `shq_users.password.renewal_text_template` (the bundle's plain text one by default) and `shq_users.password.renewal_html_template` (none by default). A template receives `reason`, `deadline` (until when the user still logs in; null once the password expired), `url` and `locale`. The texts are translated in six languages, in the domain `shq_users`, under `password_renewal`.

## Warning by email before the expiry

`shq:user:password:warn`, run from a cron, warns once each user whose password is about to expire: within the warning period, or before the date of a forced renewal.

```
0 4 * * * cd /srv/app && bin/console shq:user:password:warn --locale=en --url=https://acme.example/password/renew
```

It needs the log of [Notifications](notifications.md): for each user it records a notification whose reference is the date the password expires, so the same expiry is never warned twice, and a new expiry — a new password, a forced renewal — is warned again. Like the commands of the renewal, it finishes with a user — records the warning, saves it, dispatches its event — before it touches the next: an interruption can cost the warning of the user at hand alone, and running the command again warns all the others.

The command sends no email. For each warning it dispatches `PasswordExpiryWarningEvent`, with the user, the notification, the locale and the URL, and the app sends the email through its mailer: whether it goes through a queue is the app's routing of Messenger, not the bundle's.

`PasswordExpiryWarningEmailFactory::create($user, $notification, $email, $locale, $url)` writes it: when the password expires and where to renew it, with no sender, and with the notification named in the header `X-SHQ-Users-Notification`.

```php
#[AsEventListener]
final class SendPasswordExpiryWarning
{
    public function __construct(
        private readonly PasswordExpiryWarningEmailFactory $emailFactory,
        private readonly MailerInterface $mailer,
    ) {
    }

    public function __invoke(PasswordExpiryWarningEvent $event): void
    {
        $user  = $event->getUserWithPasswordRenewal();
        $email = $this->emailFactory->create($user, $event->getNotification(), $user->getEmail(), $event->getLocale(), $event->getRenewalUrl());

        $this->mailer->send($email->from('noreply@acme.example'));
    }
}
```

When `symfony/mailer` is installed, the bundle listens to the mailer: once the email is handed to the server, or fails to be, it marks the notification sent or failed, in the request or in the worker that sent it. The templates are `shq_users.password.expiry_warning_text_template` (the bundle's plain text one by default) and `expiry_warning_html_template` (none by default); a template receives `expires_at`, `url` and `locale`, and the texts are translated in six languages under `password_expiry_warning`.

