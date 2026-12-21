# Exceptions

Every exception of the bundle extends `UsersException`, so an app can catch them all at once. All are in `SerendipityHQ\Bundle\UsersBundle\Exception`.

- `UsersException`
    - `UsersManagerException` — `managerNotFound()`: no manager for that provider; `providerMustBeSpecified()`: there are more providers and none was named.
    - `UserClassMustImplementInterface` — the user class lacks an interface a feature needs.
        - `UserClassMustImplementUserInterface`
        - `UserClassMustImplementHasPlainPasswordInterface`
        - `UserClassMustImplementHasRolesInterface`
    - `PasswordException`
        - `PasswordRequired` — a password was to be hashed, but there is none.
        - `PasswordEncodingError` — the hash does not verify against the password.
        - `PasswordResetException` — anything of the [password reset](password-reset.md).
            - `PasswordResetRequestException` — a request refused by the throttling.
                - `PasswordResetTokenTooMuchStillActive`
                - `PasswordResetTokenTooMuchFastRequests`
            - `PasswordResetTokenException`
                - `PasswordResetTokenClassNotImplemented` — the token entity is missing.
                - `PasswordResetTokenClassMustImplementPasswordResetTokenInterfaceInterface` — the token entity does not implement the interface.
                - `PasswordResetTokenExpired`
                - `PasswordResetTokenInvalid`
    - `RolesException`
        - `RoleInvalidException` — `getRole()` and `getErrors()` say which role and why.

## Example

```php
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenException;

try {
    $user = $passwordManager->findUserByPublicToken($token);
} catch (PasswordResetTokenExpired) {
    // Offer to send a new link.
} catch (PasswordResetTokenException) {
    // The token is not valid.
}
```
