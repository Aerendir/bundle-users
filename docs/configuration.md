# Configuration

Every option has a default: the bundle works without any `shq_users` configuration.

## Reference

```yaml
# config/packages/shq_users.yaml
shq_users:
    # The class of the app that records the notifications sent to the users. Null: none are recorded.
    notification_class: ~
    password:
        # How old a password can get before it expires, as a relative date format ("90 days"). Null: never.
        max_age: ~
        # How long before its password expires the user is warned, as a relative date format ("14 days"). Null: not before.
        warning_period: ~
        force_renewal_on_magic_link_login: true
        # The Twig templates of the email PasswordRenewalEmailFactory builds: text, HTML, or both. Null for none.
        renewal_text_template: '@SHQUsers/email/password_renewal.txt.twig'
        renewal_html_template: ~
        # The Twig templates of the email PasswordResetEmailFactory builds: text, HTML, or both. Null for none.
        reset_text_template: '@SHQUsers/email/password_reset.txt.twig'
        reset_html_template: ~
        reset_request:
            # The FQCN of the entity that stores the reset tokens: see "Password reset".
            token_class: '\App\Entity\PasswordResetToken'
            # How long a reset token is valid, in seconds.
            token_lifetime: 3600
            throttling:
                # How many tokens not yet expired a user can have at the same time.
                max_active_tokens: 3
                # The minimum time, in seconds, between two reset requests of the same user.
                min_time_between_tokens: 180
            lifespan:
                # How long an expired token is kept before cleanExpiredTokens() deletes it...
                amount_of: 3
                # ...and the unit: sec, second, seconds, min, minute, minutes, hour, hours,
                # day, days, week, weeks, month, months, year, years.
                unit: week
            # Whether a reset signs the user in, and through which firewall: off by default.
            then_sign_in:
                enabled: false
                firewall: ~
                authenticator: ~
    email_confirmation:
        # How long a confirmation link lasts, as a relative date format.
        lifespan: '+1 day'
        token_class: SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken
        # The Twig templates of the email EmailConfirmationEmailFactory builds: text, HTML, or both. Null for none.
        text_template: '@SHQUsers/email/email_confirmation.txt.twig'
        html_template: ~
```

| Option | Default | What it does |
|---|---|---|
| `notification_class` | none | The class of the app that records the notifications sent to the users: see [Notifications](notifications.md). |
| `password.max_age` | none | How old a password can get: from then on the login is refused until it is renewed. See [Password renewal](password-renewal.md). |
| `password.warning_period` | none | How long before its password expires the user is warned at login. |
| `password.force_renewal_on_magic_link_login` | `true` | Whether a user whose password is to renew is refused also when it logs in with a magic link: see [Magic links](magic-links.md). |
| `password.expiry_warning_text_template` | `@SHQUsers/email/password_expiry_warning.txt.twig` | The text part of the email `PasswordExpiryWarningEmailFactory` builds; null for none. |
| `password.expiry_warning_html_template` | none | The HTML part of that email; null for none. |
| `password.renewal_text_template` | `@SHQUsers/email/password_renewal.txt.twig` | The text part of the email `PasswordRenewalEmailFactory` builds; null for none. |
| `password.renewal_html_template` | none | The HTML part of that email; null for none. |
| `password.reset_text_template` | `@SHQUsers/email/password_reset.txt.twig` | The text part of the email `PasswordResetEmailFactory` builds; null for none. |
| `password.reset_html_template` | none | The HTML part of that email; null for none. |
| `password.reset_request.token_class` | `\App\Entity\PasswordResetToken` | The entity of the reset tokens. When the class does not exist, the reset flow is off and its methods throw `PasswordResetTokenClassNotImplemented`. |
| `password.reset_request.token_lifetime` | `3600` | How long a reset token is valid, in seconds. |
| `password.reset_request.throttling.max_active_tokens` | `3` | Past this number of valid tokens, a new request throws `PasswordResetTokenTooMuchStillActive`. |
| `password.reset_request.throttling.min_time_between_tokens` | `180` | A request sooner than this, in seconds, after the last one throws `PasswordResetTokenTooMuchFastRequests`. |
| `password.reset_request.lifespan.amount_of` | `3` | With `unit`, how long an expired token is kept: `PasswordManager::cleanExpiredTokens()` deletes the tokens expired longer ago than this. |
| `password.reset_request.lifespan.unit` | `week` | A unit of PHP's relative date formats. |
| `password.reset_request.then_sign_in.enabled` | `false` | Whether `PasswordManager::signInAfterReset()` signs the user in after a reset. Off, the user signs in with the new password. |
| `password.reset_request.then_sign_in.firewall` | none | The firewall the user signs in to; required when `then_sign_in` is enabled. |
| `password.reset_request.then_sign_in.authenticator` | none | The authenticator of that firewall, when it has more than one: `json_login`, `form_login` or a service id. |

| `email_confirmation.lifespan` | `+1 day` | How long a [confirmation](email-confirmation.md) link lasts. |
| `email_confirmation.token_class` | `EmailConfirmationToken` | The class of the confirmation tokens: an app that puts more data in them extends `EmailConfirmationToken`. It must implement `EmailConfirmationTokenInterface`. |
| `email_confirmation.text_template` | `@SHQUsers/email/email_confirmation.txt.twig` | The text part of the email `EmailConfirmationEmailFactory` builds; null for none. |
| `email_confirmation.html_template` | none | The HTML part of that email; null for none. |

`token_lifetime` decides how long a reset token is valid; `lifespan` only decides when the expired ones are deleted.

## Example: fewer requests, and expired tokens deleted sooner

```yaml
shq_users:
    password:
        reset_request:
            token_class: App\Security\PasswordResetToken
            throttling:
                max_active_tokens: 1
                min_time_between_tokens: 300
            lifespan:
                amount_of: 1
                unit: day
```

## Providers

`shq_users.providers` is filled by the bundle itself from the `entity` providers of `security.yaml` (see [Installation](installation.md)): there is no need to write it.
