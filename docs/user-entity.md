# The user entity

A user of the app is a Doctrine entity that implements Symfony's `UserInterface`. Each interface of the bundle it also implements turns on a feature; each has a trait that implements it.

| Interface | Trait | Enables |
|---|---|---|
| `HasPlainPasswordInterface` | `HasPlainPasswordTrait` | Automatic hashing of the password, creating users with a password, changing and resetting it. |
| `HasRolesInterface` | — | Adding and removing roles with the manager and the commands. |
| `HasEmailConfirmationInterface` | `HasEmailConfirmationTrait` | The [email confirmation](email-confirmation.md), and refusing the login of a user that did not confirm it. |
| `HasPasswordRenewalInterface` | `HasPasswordRenewalTrait` | The [password renewal](password-renewal.md): expiring passwords, forcing their renewal, and refusing the login from the date the password expires. |
| `HasLastLoginInterface` | `HasLastLoginTrait` | The [last login](last-login.md): recording when the user logged in for the last time. |
| `HasActivationInterface` | `HasActivationTrait` | The [activation](activation.md): activating and deactivating a user, and refusing the login of a deactivated one. |

All of them are in the namespace `SerendipityHQ\Bundle\UsersBundle\Model\Property`.

## `HasPlainPasswordInterface`

It extends Symfony's `PasswordAuthenticatedUserInterface` and adds `getPlainPassword()`, `setPlainPassword()` and `setPassword()`. `HasPlainPasswordTrait` adds the property `plainPassword`, which is not mapped: it lives only in memory.

When the entity is flushed with a plain password set, the bundle hashes it and sets the result with `setPassword()`: see [Passwords](password.md). The bundle never calls `eraseCredentials()`: clearing the plain password is the app's job, after it no longer needs it.

## `HasRolesInterface`

It asks for `getRoles()`, from `UserInterface`, and `setRoles(array $roles)`. There is no trait: the roles are usually a JSON column, as in the example below. See [Roles](roles.md).

## `HasActivationInterface`

It asks for `getActivationState()` and `setActivationState()`, used by the state machine `shq_users_activation`, and `isActive()`. `HasActivationTrait` maps the column `activationState`, a string, `active` by default: a new user is active.

The state changes only through the state machine, with `ActivationManager`: see [Activation](activation.md).

Before this, the trait had a boolean column `active`, `false` by default, and the methods `activate()` and `deactivate()`. An app that used it moves the values to `activationState` (`active` or `deactivated`) with a migration of its own.

## `HasEmailConfirmationInterface`

It asks for `getEmailConfirmationState()` and `setEmailConfirmationState()`, used by the state machine `shq_users_email_confirmation`, and `isEmailConfirmed()`. `HasEmailConfirmationTrait` maps the column `emailConfirmationState`, a string, `unconfirmed` by default. See [Email confirmation](email-confirmation.md).

## `HasPasswordRenewalInterface`

It asks for the state used by the state machine `shq_users_password_renewal` (`getPasswordRenewalState()`, `setPasswordRenewalState()`), when the password changed (`getPasswordChangedAt()`, `setPasswordChangedAt()`), when it expires (`getPasswordExpiresAt()`, `setPasswordExpiresAt()`) and `isPasswordRenewalRequired()`. `HasPasswordRenewalTrait` maps the three columns, with a valid password by default. See [Password renewal](password-renewal.md).

## `HasLastLoginInterface`

It asks for `getLastLoginAt()` and `setLastLoginAt()`. `HasLastLoginTrait` maps the column `lastLoginAt`, null until the first login. See [Last login](last-login.md).

## A complete example

```php
// src/Entity/User.php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationTrait;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordTrait;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasRolesInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
#[ORM\Table(name: 'users')]
class User implements UserInterface, HasPlainPasswordInterface, HasRolesInterface, HasActivationInterface
{
    use HasPlainPasswordTrait;
    use HasActivationTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 180, unique: true)]
    private string $email;

    /** @var list<string> */
    #[ORM\Column]
    private array $roles = [];

    #[ORM\Column]
    private ?string $password = null;

    public function getEmail(): string
    {
        return $this->email;
    }

    // The bundle's UsersManager sets the unique through this setter.
    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getUserIdentifier(): string
    {
        return $this->email;
    }

    public function getRoles(): array
    {
        return array_values(array_unique([...$this->roles, 'ROLE_USER']));
    }

    public function setRoles(array $roles): void
    {
        $this->roles = $roles;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(string $password): void
    {
        $this->password = $password;
    }

    public function eraseCredentials(): void
    {
        $this->plainPassword = null;
    }
}
```

The property named in `security.yaml` (`email` here) needs a setter: the [users manager](users-manager.md) writes it through Symfony's PropertyAccess when it creates a user.
