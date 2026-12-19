# Magic links

A magic link is a signed link the user receives by email and that logs it in without a password. Symfony provides them as the [login link](https://symfony.com/doc/current/security/login_link.html) authenticator: the bundle does not replace it, it makes it work with the state of the users.

## What the bundle does

The bundle recognises the logins made with a magic link on every firewall, with no configuration: `MagicLinkLoginListener` listens to the check of the passport, before the user checkers run, and acts only when the authenticator is Symfony's login link one.

- **The email is confirmed.** The user clicked a link sent to its email, which proves it owns it: when its email is not confirmed yet, the listener confirms it before the checkers run, so [`UserEmailConfirmationStatusChecker`](email-confirmation.md) lets it in. The confirmation is saved only when the login succeeds: this is the one place where the bundle flushes the entity manager, as there is no controller of the app to do it.
- **A deactivated user stays out.** [`UserActivationStatusChecker`](activation.md) refuses it as it refuses any other login.
- **A password to renew blocks the user, unless the app says otherwise.** By default [`UserPasswordRenewalStatusChecker`](password-renewal.md) refuses a user whose password is to renew also when it logs in with a magic link: an app whose users have a password too wants them to renew it. An app whose users may not use a password at all sets `shq_users.password.force_renewal_on_magic_link_login` to `false`, and the checker lets them in.

```yaml
# config/packages/shq_users.yaml
shq_users:
    password:
        force_renewal_on_magic_link_login: false
```

## Configuring the magic links

Configure the login link on the firewall as Symfony's documentation says. Put the states of the bundle among its `signature_properties`: a link stops working as soon as one of them changes, so a link sent before a user was deactivated, or before its password was forced to renew, cannot be used afterwards.

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            user_checker: security.user_checker.chain.main
            login_link:
                check_route: login_check
                signature_properties: [email, activationState, passwordRenewalState]
                lifetime: 600
                max_uses: 1
```
