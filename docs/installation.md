# Installation

## Requirements

- PHP 8.2 or later.
- Symfony 6.4, 7.4 or 8.
- Doctrine ORM 2.7 or later.
- Symfony's Workflow component, installed with the bundle: the states of a user are its state machines.
- Optional: `symfony/twig-bridge` and `symfony/mime` (with `egulias/email-validator`), to let the bundle write its emails for the app to send.
- An app whose users are Doctrine entities, read by an `entity` user provider of Symfony's security.

## Install the package

```console
composer require serendipity_hq/bundle-users
```

## Enable the bundle

Symfony Flex enables it for you. Without Flex, add it to `config/bundles.php`:

```php
// config/bundles.php
return [
    // ...
    SerendipityHQ\Bundle\UsersBundle\SHQUsersBundle::class => ['all' => true],
];
```

## The user provider

The bundle reads the user providers from the configuration of Symfony's security: it needs at least one `entity` provider, and creates a [users manager](users-manager.md) for each of them.

```yaml
# config/packages/security.yaml
security:
    providers:
        app_users:
            entity:
                class: App\Entity\User
                property: email
```

`class` is the user entity, `property` the field that identifies a user: the bundle uses it as the user's "unique", for example in `shq:user:create <unique> <pass>`.

The container fails to compile when no provider is listed (`Security providers are not listed.`) or when a provider is not an `entity` one (`It seems you have not configured any Entity User Provider in the security of Symfony.`).

## Next steps

1. Make the user entity implement the interfaces it needs: [The user entity](user-entity.md).
2. Create the first user from the console: [Commands](commands.md).
