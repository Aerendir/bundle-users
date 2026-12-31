# Serendipity HQ Users Bundle — Documentation

The bundle adds to Symfony's own security the tools to manage the users of an app: create them, give and take their roles, activate and deactivate them, hash their passwords, change and reset them.

It offers tools, and takes no decision for the app: it never flushes the entity manager (but at the end of a login, where no code of the app can do it: see [Last login](last-login.md) and [Magic links](magic-links.md)), never sends an email, never puts anything on a firewall. The app decides when and how to use each tool.

## Pages

- [Installation](installation.md): requirements, Composer, `bundles.php` and the user provider the bundle needs.
- [Configuration](configuration.md): every option of `shq_users`, with its default.
- [The user entity](user-entity.md): the interfaces and traits a user implements, and what each one enables.
- [The users manager](users-manager.md): creating and loading users from code, with one or more providers.
- [Commands](commands.md): the console commands, and how to extend them.
- [Roles](roles.md): adding and removing roles, and the rules a role name follows.
- [Email confirmation](email-confirmation.md): confirming an email with a link, the email the bundle can write for the app, and refusing the login of an unconfirmed user.
- [Activation](activation.md): activating and deactivating users, and refusing the login of a deactivated one.
- [Passwords](password.md): how passwords are hashed, and how a user changes its own.
- [Notifications](notifications.md): the log of the notifications sent to the users, and the class the app writes for it.
- [Password renewal](password-renewal.md): expiring old passwords, forcing everybody to renew theirs, warning the user before its password expires, and the dedicated renewal flow.
- [Password reset](password-reset.md): the whole flow to reset a forgotten password.
- [Last login](last-login.md): recording when a user logged in for the last time.
- [Magic links](magic-links.md): what the bundle does when a user logs in with Symfony's login link.
- [Events](events.md): every event the bundle dispatches, and when.
- [Exceptions](exceptions.md): the exceptions the bundle throws, as a tree.
