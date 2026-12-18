# Roles

The [users manager](users-manager.md) adds and removes roles of a user that implements `HasRolesInterface`. It changes the user and does not flush.

```php
$usersManager->addRoles($user, ['ROLE_ADMIN', 'ROLE_EDITOR']);
$usersManager->removeRoles($user, 'ROLE_EDITOR');
$entityManager->flush();
```

Both accept a single role or an array, and return the user.

- `addRoles()` validates each role before adding it, and keeps each role once.
- `removeRoles()` removes the roles the user has, and ignores the others.
- Both throw `UserClassMustImplementHasRolesInterface` for a user without roles.

From the console, `shq:user:role:add` and `shq:user:role:rem` do the same: see [Commands](commands.md).

## The rules of a role name

`RolesValidator` checks that a role:

1. contains only uppercase letters, digits and underscores;
2. starts with `ROLE_`.

`addRoles()` throws `RoleInvalidException` for the first role that breaks a rule: `getRole()` gives the role, `getErrors()` the reasons.

The validator can be used on its own, for example before saving the roles a form sends:

```php
use SerendipityHQ\Bundle\UsersBundle\Validator\RolesValidator;

$errors = RolesValidator::validate(['ROLE_ADMIN', 'editor']);
// ['editor' => [
//     'Role name can contain only UPPERCASE LETTERS, numbers and underscores (ex.: ROLE_ADMIN).',
//     'Must start with "ROLE_" (ex.: ROLE_ADMIN).',
// ]]

if ([] !== $errors) {
    throw new \InvalidArgumentException(RolesValidator::formatErrors($errors));
}
```

`validate()` accepts a role or an array of roles; `validateRole()` checks one; `formatErrors()` turns the errors into a single message.
