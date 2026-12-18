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

1. `createToken($user, $email)` signs a token with the user's unique, the email to confirm and its expiry (`shq_users.email_confirmation.lifespan`, `+1 day` by default). The app chooses the email: a user can have more than one.
2. The app builds the link with the token, and `sendConfirmationEmail($email, $url, $locale)` sends it.
3. When the link is opened, `confirmWithToken($token)` finds the user, checks the token and confirms the email.

```php
// After the registration
$token = $emailConfirmationManager->createToken($user, $user->getEmail());
$url   = $urlGenerator->generate('app_confirm_email', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL);
$emailConfirmationManager->sendConfirmationEmail($user->getEmail(), $url, $request->getLocale());
$entityManager->flush();
```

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
    $email = $this->emailConfirmationManager->readEmail($token);

    $this->entityManager->flush();

    return $this->redirectToRoute('app_login');
}
```

The token stops working once the email is confirmed, and when it expires. Whether the email of the token still belongs to its user is for the app to check, with `readEmail($token)`: the bundle does not know where the app keeps the emails of a user.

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

## The email

The bundle sends it with Symfony's mailer, from `shq_users.mailer.from`, which is required to send it. It has a text part and an HTML part, each from a Twig template the configuration can replace, and each optional:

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
    mailer:
        from: 'Acme <noreply@acme.example>'
    email_confirmation:
        html_template: emails/confirm_email.html.twig
```

The subject and the bundle's text are translated in English (the default), Italian, French, Spanish, German and Portuguese, in the domain `shq_users`: the key `email_confirmation.subject` and `email_confirmation.body`. An app overrides them with a file `translations/shq_users.<locale>.yaml` of its own.
