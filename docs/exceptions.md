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
        - `CurrentPasswordInvalid` — the current password given to renew it is not the user's.
        - `PasswordMaxAgeNotConfigured` — passwords were asked to expire, but `shq_users.password.max_age` is not set.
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
    - `RolesException`
        - `RoleInvalidException` — `getRole()` and `getErrors()` say which role and why.

## Login exceptions

The exceptions the [user checkers](activation.md#refusing-the-login-of-a-deactivated-user) throw at login extend Symfony's security exceptions instead, so that Symfony handles them as any failed login:

| Exception | Extends | Message key | When |
|---|---|---|---|
| `UserDeactivated` | `DisabledException` | `USER_DEACTIVATED` | The user is deactivated. |
| `EmailNotConfirmed` | `AccountStatusException` | `EMAIL_NOT_CONFIRMED` | The user did not confirm its email. |
| `PasswordExpired` | `AccountStatusException` | `PASSWORD_EXPIRED` | The password expired and its grace period is over. |
| `PasswordRenewalForced` | `AccountStatusException` | `PASSWORD_RENEWAL_FORCED` | The renewal was forced and its grace period is over. |

The checkers refuse in `checkPostAuth()`, once the credentials are verified: only who gives the right password learns the state of the account. A wrong password is refused as wrong credentials, the same for every user.

`getMessageKey()` returns a key, not a message: the app translates it into the user's language. Symfony hides it unless the firewall exposes the errors on the state of the account:

```yaml
# config/packages/security.yaml
security:
    expose_security_errors: account_status
```

With it, a JSON login answers the key — with LexikJWTAuthenticationBundle, `{"code": 401, "message": "EMAIL_NOT_CONFIRMED"}`.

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
