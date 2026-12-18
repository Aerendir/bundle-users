# Password renewal

A password has to be renewed when it is too old, or when the app forces every user to renew it, for example after a data breach. A grace period can leave the user free to log in for a while; afterwards the login is refused until the password is renewed. Renewing is a dedicated flow: the user gives the current password and the new one.

The state is the state machine `shq_users_password_renewal`, which the bundle adds to the framework's configuration by itself.

| Place | Meaning |
|---|---|
| `valid` | The password is valid. A new user starts here. |
| `expired` | The password is older than `shq_users.password.max_age`. |
| `renewal_forced` | The app asked every user to renew the password. |

| Transition | From | To |
|---|---|---|
| `expire` | `valid` | `expired` |
| `force_renewal` | `valid`, `expired` | `renewal_forced` |
| `renew` | `expired`, `renewal_forced` | `valid` |

The names are constants of `SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal`.

## The user

The user implements `HasPasswordRenewalInterface` and uses `HasPasswordRenewalTrait`, which maps three columns: the state (`passwordRenewalState`), when the password was set or last changed (`passwordChangedAt`), and until when a user whose password is to renew can still log in (`passwordRenewalDeadline`). See [The user entity](user-entity.md).

The bundle's [hashing listener](password.md#hashing) records `passwordChangedAt` every time it hashes a new password.

## Expiring the old passwords

Passwords do not expire by themselves: `shq:user:password:expire` finds the valid ones older than `max_age` and expires them. Run it from a cron, for example once a day:

```yaml
# config/packages/shq_users.yaml
shq_users:
    password:
        max_age: '90 days'
```

```
0 3 * * * cd /srv/app && bin/console shq:user:password:expire --grace="+7 days" --notify
```

Without `max_age` the command throws `PasswordMaxAgeNotConfigured`.

## Forcing the renewal for everybody

```console
$ bin/console shq:user:password:force-renew --notify

 [OK] 1250 users have to renew their password.
```

Without `--grace` there is no grace period: from now on nobody logs in until the password is renewed. See [Commands](commands.md) for every option.

## From code

`PasswordRenewalManager` does the same work and never flushes.

| Method | What it does |
|---|---|
| `isOutdated($user)` | Whether the password is older than `max_age`. |
| `findOutdated()` | The users whose password is valid but older than `max_age`. |
| `findForceable()` | The users whose renewal is not forced yet. |
| `canExpire($user)`, `expire($user, $grace)` | Expires the password; `$grace` is a relative date format (`+7 days`), null for none. |
| `canForceRenewal($user)`, `forceRenewal($user, $grace)` | Forces the renewal, with the same grace. |
| `canRenew($user)`, `renew($user, $current, $new)` | The dedicated renewal flow, below. |
| `markRenewed($user)` | Makes the password valid again whatever the flow that set the new one. |

## The login

`UserPasswordRenewalStatusChecker` decides what happens at login to a user whose password is to renew:

- during the grace period, the user logs in, and the checker dispatches `PasswordRenewalPendingEvent`, with the reason (`expired` or `renewal_forced`) and the deadline, so the app can tell the user;
- after it, or without one, the login is refused with `PasswordExpired` or `PasswordRenewalForced`, so the app knows which one and can lead the user to the renewal page.

The bundle puts it on no firewall: set it as the other checkers, see [Activation](activation.md#refusing-the-login-of-a-deactivated-user).

```php
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalPendingEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

// Keeps the reason and the deadline for the response of the login, for the frontend to show a banner.
#[AsEventListener]
final class TellThePasswordIsToRenew
{
    public function __construct(private readonly RequestStack $requestStack)
    {
    }

    public function __invoke(PasswordRenewalPendingEvent $event): void
    {
        $this->requestStack->getCurrentRequest()?->attributes->set('password_renewal', [
            'reason'   => $event->getReason(),
            'deadline' => $event->getDeadline()?->format(\DATE_ATOM),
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

`PasswordRenewalEmailFactory::create($user, $email, $locale, $url)` can write the email for it: a Symfony `TemplatedEmail` addressed to `$email`, that says why the password is to renew, until when the user can still log in and where to renew it, in the locale asked, with no sender. The app adds the sender and sends it, or ignores the factory. The bundle registers it only when `symfony/twig-bridge` and `symfony/mime` are installed.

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
        $email = $this->emailFactory->create($user, $user->getEmail(), $event->getLocale(), $event->getRenewalUrl());

        $this->mailer->send($email->from('noreply@acme.example'));
    }
}
```

The text part and the HTML part come from Twig templates the configuration can replace, each optional: `shq_users.password.renewal_text_template` (the bundle's plain text one by default) and `shq_users.password.renewal_html_template` (none by default). A template receives `reason`, `deadline`, `url` and `locale`. The texts are translated in six languages, in the domain `shq_users`, under `password_renewal`.
