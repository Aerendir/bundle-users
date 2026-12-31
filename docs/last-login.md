# Last login

The bundle records when a user logged in for the last time, whatever the way it logged in: a password, a magic link, an OAuth provider.

## The user

The user implements `HasLastLoginInterface` and uses `HasLastLoginTrait`, which maps the column `lastLoginAt`: null until the first login. See [The user entity](user-entity.md). There is nothing to configure.

## What counts as a login

`LastLoginListener` listens to Symfony's `security.interactive_login`, on every firewall, and saves the user. Symfony dispatches it when an authenticator says it is interactive: the user did something to log in. All the ones of Symfony that log a user in say so: the form, the JSON login, the login link. A request that only carries a token, as a JWT, is not a login, and changes nothing.

An authenticator of the app has to say it too, or its logins are not recorded:

```php
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\InteractiveAuthenticatorInterface;

final class OAuthAuthenticator extends AbstractAuthenticator implements InteractiveAuthenticatorInterface
{
    public function isInteractive(): bool
    {
        return true;
    }

    // ...
}
```

## A user that enters without a firewall

An app that lets a user in by itself, as a registration that answers a token to the user it creates, records the login with `LastLoginManager`, which does not flush:

```php
$this->lastLoginManager->record($user);
$this->entityManager->flush();
```
