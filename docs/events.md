# Events

The bundle dispatches these events with Symfony's event dispatcher. All are in `SerendipityHQ\Bundle\UsersBundle\Event`.

| Event | Dispatched by | When | Carries |
|---|---|---|---|
| `UserCreatedEvent` | `UsersManager::create()` | A user was created, before it is persisted. Stopping its propagation keeps the manager from persisting it. | `getUser()`, `getProvider()` |
| `UserUpdatedEvent` | `UsersManager::updated()` | The app says it changed a user. | `getUser()`, `getProvider()` |
| `UserPasswordChangedEvent` | `UsersManager::passwordChanged()` | The app says a user changed its password. | `getUser()`, `getProvider()` |
| `PasswordRenewalPendingEvent` | `UserPasswordRenewalStatusChecker` | At login, during the grace period of a password to renew. | `getUser()`, `getReason()`, `getDeadline()` |
| `PasswordRenewalRequestedEvent` | `shq:user:password:expire` and `shq:user:password:force-renew` with `--notify` | For each user asked to renew its password: send it the email. | `getUserWithPasswordRenewal()`, `getLocale()`, `getRenewalUrl()` |
| `PasswordResetTokenCreatedEvent` | `PasswordManager::handleResetRequest()` | A reset token was created: send it to the user. | `getUser()`, `getToken()` (`PasswordResetTokenPublic`: `getPublicToken()`, `getExpiresAt()`, `getLifetime()`) |
| `PasswordResetTokenCreationFailedEvent` | `PasswordManager::handleResetRequest()` | The token could not be created. | `getThrowable()` |

The user events extend `UserAbstractEvent`: an app can extend it too, for events of its own about a user.

## Example: welcoming a new user

```php
namespace App\EventListener;

use SerendipityHQ\Bundle\UsersBundle\Event\UserCreatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class WelcomeNewUser
{
    public function __construct(private readonly WelcomeMailer $welcomeMailer)
    {
    }

    public function __invoke(UserCreatedEvent $event): void
    {
        // The user is not saved yet: the app flushes it after create().
        $this->welcomeMailer->queueFor($event->getUser());
    }
}
```

## Example: telling the app a password changed

```php
$user->setPlainPassword($newPassword);
$usersManager->passwordChanged($user); // dispatches UserPasswordChangedEvent
$entityManager->flush();
```

For the reset token events, see [Password reset](password-reset.md); for the renewal events, see [Password renewal](password-renewal.md).
