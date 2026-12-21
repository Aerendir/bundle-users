# The users manager

`UsersManager` creates and loads the users of one provider of `security.yaml`. The bundle creates one for each `entity` provider and collects them in `UsersManagerRegistry`.

The manager never flushes the entity manager: the controller or the command that uses it decides when to save.

## Getting a manager

With a single provider, inject `UsersManagerInterface`:

```php
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerInterface;

final class RegistrationController
{
    public function __construct(private readonly UsersManagerInterface $usersManager)
    {
    }
}
```

With more providers, name the argument after the provider, followed by `Manager`: the bundle registers an alias for each one.

```php
public function __construct(
    private readonly UsersManagerInterface $adminsManager,    // the provider "admins"
    private readonly UsersManagerInterface $customersManager, // the provider "customers"
) {
}
```

The manager of a provider is also the service `shq_users.managers.<provider>`. To choose the provider at runtime, inject `UsersManagerRegistry` and ask for it by its name:

```php
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerRegistry;

$manager = $usersManagerRegistry->getManager('admins');
```

`getManager()` without a name works only when there is one provider; otherwise it throws `UsersManagerException`, which also says which providers exist. `hasProvider()` and `getManagers()` tell which ones are there.

## Creating a user

```php
$user = $usersManager->create('jane@example.com', 'a-strong-password');
$entityManager->flush();
```

`create(string|\Stringable $unique, ?string $pass = null)`:

1. instantiates the user class of the provider;
2. writes `$unique` in the provider's property (`email` above) through PropertyAccess, as it is: a value object that is `\Stringable`, such as an `Email`, reaches the user's setter unchanged;
3. when `$pass` is given, sets it as the plain password, which is hashed at flush (see [Passwords](password.md)); without it the user has no password, for example because it signs in some other way;
4. dispatches `UserCreatedEvent`;
5. persists the user, unless a listener stopped the event's propagation.

It throws `UserClassMustImplementUserInterface` when the class is not a user, and `UserClassMustImplementHasPlainPasswordInterface` when a password is given to a user without a plain password.

### Deciding yourself whether to persist

```php
use SerendipityHQ\Bundle\UsersBundle\Event\UserCreatedEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final class OnlyInvitedUsers
{
    public function __invoke(UserCreatedEvent $event): void
    {
        if (false === $this->isInvited($event->getUser())) {
            // The manager returns the user, but does not persist it.
            $event->stopPropagation();
        }
    }
}
```

### A user with other required fields

`create()` sets only the unique and the password. When the user entity has other columns that cannot be null — a name, a company — flushing the new user fails, and so does `shq:user:create`. Two ways out:

1. **Fill them in a listener of `UserCreatedEvent`**, which runs before the user is persisted. The bundle's command keeps working, and the value is a placeholder the user changes afterwards:

   ```php
   use SerendipityHQ\Bundle\UsersBundle\Event\UserCreatedEvent;
   use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

   #[AsEventListener]
   final class GiveANameToNewUsers
   {
       public function __invoke(UserCreatedEvent $event): void
       {
           $user = $event->getUser();

           if ($user instanceof User && false === $user->hasName()) {
               $user->setName($user->getEmail());
           }
       }
   }
   ```

2. **Write a command of the app** that takes the other fields as arguments, creates the user with `create()` and sets them before the flush: see [Commands](commands.md). The values are real from the start; the bundle's `shq:user:create` is then left unused.

## Loading a user

```php
$user = $usersManager->load('jane@example.com'); // null when there is none
```

`load(string|\Stringable $primaryProperty)` looks the user up by the provider's property, passing the value as it is: the mapping of the property decides how it is compared.

## Roles

`addRoles()` and `removeRoles()` are described in [Roles](roles.md).

## Telling the app what changed

`updated(UserInterface $user)` dispatches `UserUpdatedEvent`, `passwordChanged(UserInterface $user)` dispatches `UserPasswordChangedEvent`: call them where the app changes a user, so its listeners know. See [Events](events.md).
