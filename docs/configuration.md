# Configuration

Every option has a default: the bundle works without any `shq_users` configuration. The only option needed to send emails is `mailer.from`.

## Reference

```yaml
# config/packages/shq_users.yaml
shq_users:
    password:
        reset_request:
            # The FQCN of the entity that stores the reset tokens: see "Password reset".
            token_class: '\App\Entity\PasswordResetToken'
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
    mailer:
        # The sender of the emails of the bundle: required only to send them.
        from: ~
    email_confirmation:
        # How long a confirmation link lasts, as a relative date format.
        lifespan: '+1 day'
        # The Twig templates of the confirmation email: text, HTML, or both. Null for none.
        text_template: '@SHQUsers/email/email_confirmation.txt.twig'
        html_template: ~
```

| Option | Default | What it does |
|---|---|---|
| `password.reset_request.token_class` | `\App\Entity\PasswordResetToken` | The entity of the reset tokens. When the class does not exist, the reset flow is off and its methods throw `PasswordResetTokenClassNotImplemented`. |
| `password.reset_request.throttling.max_active_tokens` | `3` | Past this number of valid tokens, a new request throws `PasswordResetTokenTooMuchStillActive`. |
| `password.reset_request.throttling.min_time_between_tokens` | `180` | A request sooner than this, in seconds, after the last one throws `PasswordResetTokenTooMuchFastRequests`. |
| `password.reset_request.lifespan.amount_of` | `3` | With `unit`, how long an expired token is kept: `PasswordManager::cleanExpiredTokens()` deletes the tokens expired longer ago than this. |
| `password.reset_request.lifespan.unit` | `week` | A unit of PHP's relative date formats. |

| `mailer.from` | none | The sender of the emails of the bundle. Sending without it throws `MailerSenderNotConfigured`. |
| `email_confirmation.lifespan` | `+1 day` | How long a [confirmation](email-confirmation.md) link lasts. |
| `email_confirmation.text_template` | `@SHQUsers/email/email_confirmation.txt.twig` | The text part of the confirmation email; null for none. |
| `email_confirmation.html_template` | none | The HTML part of the confirmation email; null for none. |

A reset token is valid for one hour (`PasswordResetHelper::RESET_TOKEN_LIFETIME`, 3600 seconds): no option changes it.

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
