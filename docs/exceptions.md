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
    - `EmailConfirmationException`
        - `EmailConfirmationTokenInvalid` — the token is malformed, not signed by this app, of no user, or its email is already confirmed.
        - `EmailConfirmationTokenExpired`
    - `MailerSenderNotConfigured` — an email was to be sent, but `shq_users.mailer.from` is not set.
    - `RolesException`
        - `RoleInvalidException` — `getRole()` and `getErrors()` say which role and why.

## Login exceptions

The exceptions the [user checkers](activation.md#refusing-the-login-of-a-deactivated-user) throw at login extend Symfony's security exceptions instead, so that Symfony handles them as any failed login:

- `UserDeactivated` extends `DisabledException`: the user is deactivated.
- `EmailNotConfirmed` extends `AccountStatusException`: the user did not confirm its email.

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
