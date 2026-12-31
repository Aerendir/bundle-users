# Events

The bundle dispatches these events with Symfony's event dispatcher. All are in `SerendipityHQ\Bundle\UsersBundle\Event`.

| Event | Dispatched by | When | Carries |
|---|---|---|---|
| `UserCreatedEvent` | `UsersManager::create()` | A user was created, before it is persisted. Stopping its propagation keeps the manager from persisting it. | `getUser()`, `getProvider()` |
| `UserUpdatedEvent` | `UsersManager::updated()` | The app says it changed a user. | `getUser()`, `getProvider()` |
| `UserPasswordChangedEvent` | `UsersManager::passwordChanged()` | The app says a user changed its password. | `getUser()`, `getProvider()` |
| `NotificationCreatedEvent` | `NotificationManager` | When a notification is created, before it is saved: fill the data of the app's own. | `getNotification()` |
| `EmailConfirmationRequestedEvent` | `EmailConfirmationManager::dispatchRequestedConfirmation()` | The confirmation of an email was asked for: send the link to the user. | `getEmail()` (the address to confirm, and to write to), `getToken()` (the token to put in the link), `getNotification()` |
| `PasswordExpiryWarningEvent` | `shq:user:password:warn` | For each user whose password is about to expire and was not warned of that expiry: send it the email. | `getUserWithPasswordRenewal()`, `getNotification()`, `getLocale()`, `getRenewalUrl()` |
| `PasswordRenewalPendingEvent` | `UserPasswordRenewalStatusChecker` | At login, within the warning period before the password expires, or before the date of a forced renewal. | `getUser()`, `getReason()`, `getExpiresAt()` |
| `PasswordRenewalRequestedEvent` | `shq:user:password:expire` and `shq:user:password:force-renew` with `--notify` | For each user asked to renew its password: send it the email. | `getUserWithPasswordRenewal()`, `getLocale()`, `getRenewalUrl()`, `getNotification()` |
| `PasswordResetTokenCreatedEvent` | `PasswordManager::dispatchRequestedReset()` | A reset token was created: send it to the user. | `getUser()`, `getPublicToken()` (the token to put in the link), `getExpiresAt()`, `getLifetime()`, `getNotification()` |
| `PasswordResetTokenCreationFailedEvent` | `PasswordManager::requestReset()` | The token could not be created. | `getThrowable()` |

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
