# Email confirmation

A user confirms an email by opening a link sent to it. Until then its email is unconfirmed: by default it cannot log in, but the app can decide otherwise.

The state is the state machine `shq_users_email_confirmation`, which the bundle adds to the framework's configuration by itself.

| Place | Meaning |
|---|---|
| `unconfirmed` | The email is not confirmed. A new user starts here. |
| `confirmed` | The email is confirmed. |

| Transition | From | To |
|---|---|---|
| `confirm` | `unconfirmed` | `confirmed` |

The names are constants of `SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation`.

## The user

The user implements `HasEmailConfirmationInterface` and uses `HasEmailConfirmationTrait`, which stores the place in the column `emailConfirmationState`. See [The user entity](user-entity.md).

## The flow

`EmailConfirmationManager` does the work and never flushes:

1. `requestConfirmation($user, $email)` signs a token with the user's unique, the email to confirm and its expiry (`shq_users.email_confirmation.lifespan`, `+1 day` by default), and records the email in the log of the [Notifications](notifications.md), when the app keeps it. The app chooses the email: a user can have more than one.
2. The app saves, then calls `dispatchRequestedConfirmation($confirmation)`, which dispatches `EmailConfirmationRequestedEvent`: a listener of the app builds the link with the token and sends it (see [Sending the link](#sending-the-link)).
3. When the link is opened, `confirmWithToken($token)` finds the user, checks the token and confirms the email.

```php
// After the registration
$confirmation = $emailConfirmationManager->requestConfirmation($user, $user->getEmail());
$entityManager->flush();
$emailConfirmationManager->dispatchRequestedConfirmation($confirmation);
```

`createToken($user, $email)` creates the token alone, for an app that tells the user in a way of its own: it records nothing.

```php
#[Route('/confirm-email/{token}', name: 'app_confirm_email')]
public function confirm(string $token): Response
{
    try {
        $user = $this->emailConfirmationManager->confirmWithToken($token);
    } catch (EmailConfirmationTokenExpired) {
        return $this->render('email/link_expired.html.twig');
    } catch (EmailConfirmationTokenInvalid) {
        throw $this->createNotFoundException();
    }

    // The token says which email it confirms: check it is still the user's.
    $email = $this->emailConfirmationManager->readToken($token)->getEmail();

    $this->entityManager->flush();

    return $this->redirectToRoute('app_login');
}
```

The token stops working once the email is confirmed, and when it expires. Whether the email of the token still belongs to its user is for the app to check: the bundle does not know where the app keeps the emails of a user.

### Reading a token

`readToken($token)` returns an `EmailConfirmationTokenInterface` with what the token carries — `getUnique()`, `getEmail()`, `getExpiresAt()`, `isExpired($now)` — without checking its expiry nor its signature: reading a token is not trusting it. A token cannot exist when it is not formally correct (a user, a valid email, a signature): the constructor of `EmailConfirmationToken` refuses it with `EmailConfirmationTokenInvalid`. `EmailConfirmation\TokenEncoder`, a service of its own, holds the format of the token: `encode()` turns a token into the string put in the link, `decode()` turns the string back into a token. An app can inject it to read tokens for its own needs.

### Extending the token

The bundle splits the work in three services, each replaceable or decorable:

- `EmailConfirmation\TokenGenerator` (`TokenGeneratorInterface`) creates the token and signs its data with the state of the confirmation of the user;
- `EmailConfirmation\TokenValidator` (`TokenValidatorInterface`) checks that a token was created for the user and that its signature matches;
- `EmailConfirmation\TokenEncoder` turns it into a string and back.

The generator and the validator exist once per provider, as `shq_users.email_confirmation.token_generator.<provider>` and `shq_users.email_confirmation.token_validator.<provider>`: decorate them by these ids.

To put more data in the token, extend `EmailConfirmationToken`, add the data to `getData()` and read them back in `fromData()`, set the class in `shq_users.email_confirmation.token_class`, and extend `TokenGenerator` to add them in `createData()`. The signature covers every key of `getData()`, so nobody can change them in the link.

```php
final class InvitationToken extends EmailConfirmationToken
{
    // getData() adds 'team', fromData() reads it back
}
```

### Confirming without a token

`confirm($user)` applies the transition directly, for an app that has its own proof of the email: for example a user that signed in with an external provider which says it verified the email. `canConfirm($user)` tells whether the email can still be confirmed.

## Refusing the login of an unconfirmed user

`UserEmailConfirmationStatusChecker` refuses at login a user whose email is not confirmed, with `EmailNotConfirmed`. The bundle puts it on no firewall: an app that lets unconfirmed users in, maybe with fewer rights, leaves it out. It is set as `UserActivationStatusChecker` is, see [Activation](activation.md#refusing-the-login-of-a-deactivated-user):

```yaml
# config/services.yaml
services:
    SerendipityHQ\Bundle\UsersBundle\Security\UserActivationStatusChecker:
        tags: [{ name: security.user_checker.main }]
    SerendipityHQ\Bundle\UsersBundle\Security\UserEmailConfirmationStatusChecker:
        tags: [{ name: security.user_checker.main }]
```

## Sending the link

Asking for a confirmation takes two steps, with the app's `flush()` between them: **without the call to `dispatchRequestedConfirmation()` no email leaves.** An email sent before the `flush()` would name a notification not saved yet, which nobody could mark sent or failed, or write to a user the app failed to save.

The event says the email to write to, the token to put in the link and the notification, which is null when the app keeps no log: the email is sent all the same. It carries the token in clear: do not save it nor log it.

```php
// src/EventListener/SendEmailConfirmationLink.php
namespace App\EventListener;

use SerendipityHQ\Bundle\UsersBundle\Email\EmailConfirmationEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Event\EmailConfirmationRequestedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener]
final class SendEmailConfirmationLink
{
    public function __construct(
        private readonly EmailConfirmationEmailFactory $emailFactory,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(EmailConfirmationRequestedEvent $event): void
    {
        $url   = $this->urlGenerator->generate('app_confirm_email', ['token' => $event->getToken()], UrlGeneratorInterface::ABSOLUTE_URL);
        $email = $this->emailFactory->create($event->getEmail(), $url, notification: $event->getNotification());

        $this->mailer->send($email->from('noreply@acme.example'));
    }
}
```

## The email

The bundle does not send the email: every app sends its emails its own way — Symfony's mailer, Messenger, a provider's API with its own templates. It gives the app what the email needs (the token, the email it confirms) and, optionally, the email itself, written but not sent.

`EmailConfirmationEmailFactory::create($email, $url, $locale, $notification)` returns a Symfony `TemplatedEmail` addressed to `$email`, with the subject and the body in the locale asked and no sender: the app adds the sender and sends it, or ignores the factory altogether. The bundle registers it only when `symfony/twig-bridge` and `symfony/mime` (with `egulias/email-validator`) are installed.

```php
use SerendipityHQ\Bundle\UsersBundle\Email\EmailConfirmationEmailFactory;

$email = $emailFactory->create($event->getEmail(), $url, 'it', $event->getNotification())
    ->from(new Address('noreply@acme.example', 'Acme'));

$bus->dispatch(new SendEmailMessage($email)); // or $mailer->send($email)
```

Its text part and its HTML part come from Twig templates the configuration can replace, each optional:

| Option | Default |
|---|---|
| `shq_users.email_confirmation.text_template` | `@SHQUsers/email/email_confirmation.txt.twig`, plain text |
| `shq_users.email_confirmation.html_template` | none |

The bundle's template is plain text and has no layout: an app with its own design sets its own templates. A template receives `url` and `locale`:

```twig
{# templates/emails/confirm_email.html.twig #}
{% extends 'emails/layout.html.twig' %}

{% block body %}
    <p>{{ 'email_confirmation.body'|trans({'%url%': url}, 'shq_users', locale) }}</p>
    <p><a href="{{ url }}">{{ url }}</a></p>
{% endblock %}
```

```yaml
# config/packages/shq_users.yaml
shq_users:
    email_confirmation:
        html_template: emails/confirm_email.html.twig
```

The subject and the bundle's text are translated in English (the default), Italian, French, Spanish, German and Portuguese, in the domain `shq_users`: the keys `email_confirmation.subject` and `email_confirmation.body`. An app overrides them with a file `translations/shq_users.<locale>.yaml` of its own.
