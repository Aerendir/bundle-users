# Commands

Every command takes the user's unique (the value of the provider's property) and the option `--provider` (`-p`), needed only when `security.yaml` has more than one provider.

| Command | Arguments | What it does |
|---|---|---|
| `shq:user:create` | `<unique> <pass>` | Creates a user with that password. |
| `shq:user:activate` | `<unique>` | Activates the user. |
| `shq:user:deactivate` | `<unique>` | Deactivates the user. |
| `shq:user:role:add` | `<unique> <roles>...` | Adds one or more roles to the user. |
| `shq:user:role:rem` | `<unique> <roles>...` | Removes one or more roles from the user. |
| `shq:user:password:expire` | — | Records as expired the passwords whose expiry came; with `--recompute`, recomputes the expiries from `shq_users.password.max_age`. |
| `shq:user:password:force-renew` | — | Asks every user to renew its password. |
| `shq:user:password:warn` | — | Warns once, by an event the app turns into an email, each user whose password is about to expire. See [Password renewal](password-renewal.md#warning-by-email-before-the-expiry). |

The commands save the user themselves: they are the ones that receive the input.

## `shq:user:create`

The user class must implement `HasPlainPasswordInterface` (see [The user entity](user-entity.md)). Before saving, the command validates the user with Symfony's validator and prints the violations.

```console
$ bin/console shq:user:create jane@example.com a-strong-password

Create user
===========

Password for user jane@example.com: a-strong-password

 [OK] User jane@example.com created.
```

With two providers:

```console
$ bin/console shq:user:create admin@example.com a-strong-password --provider=admins
```

### Doing more when a user is created

`UserCreateCommand` is final. To do something with every user it creates, listen to `UserCreatedEvent` (see [Events](events.md)), or write a command of your own on the [users manager](users-manager.md):

```php
use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('app:user:create-admin')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly UsersManagerInterface $usersManager,
        private readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED)->addArgument('pass', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $user = $this->usersManager->create($input->getArgument('email'), $input->getArgument('pass'));
        $this->usersManager->addRoles($user, 'ROLE_ADMIN');
        $this->entityManager->flush();

        return self::SUCCESS;
    }
}
```

## `shq:user:activate` and `shq:user:deactivate`

The user class must implement `HasActivationInterface`. The commands apply the transitions of the [activation](activation.md) state machine and save the user; when the user is already in the state asked, they say so and change nothing.

```console
$ bin/console shq:user:deactivate jane@example.com

 [OK] User jane@example.com deactivated.

$ bin/console shq:user:deactivate jane@example.com

 [WARNING] User jane@example.com is already deactivated.
```

## `shq:user:role:add` and `shq:user:role:rem`

The user class must implement `HasRolesInterface`. Each role must follow the rules in [Roles](roles.md): a wrong one stops the command with `RoleInvalidException`, which says why, and nothing is saved.

```console
$ bin/console shq:user:role:add jane@example.com ROLE_ADMIN ROLE_EDITOR

 [OK] Roles added to user jane@example.com.
```

## `shq:user:password:expire` and `shq:user:password:force-renew`

They act on every user at once, so they take no unique. See [Password renewal](password-renewal.md).

- `shq:user:password:expire` moves to `expired` the valid passwords whose expiry came: the login is refused from the expiry on anyway, this records it, and with `--notify` asks the app to tell the users. Run it from a cron, for example once a day. With `-r`, `--recompute` it sets instead when each valid password expires from the current `shq_users.password.max_age`, after it changed.
- `shq:user:password:force-renew` asks every user to renew its password, whatever its age: for example after a data breach. Run it by hand, when it is needed.

| Option | What it does |
|---|---|
| `-t`, `--at` | `force-renew` only. When the passwords expire, as a date or a relative date format not in the past (`+7 days`, `2027-01-31`): until then the users log in and are warned. Without it, they cannot log in until they renew their password. |
| `-r`, `--recompute` | `expire` only. Recomputes the expiries from `shq_users.password.max_age` instead of recording the expired passwords. |
| `-a`, `--notify` | Dispatches `PasswordRenewalRequestedEvent` for each user: the app sends the email, to the address it chooses. |
| `-l`, `--locale` | The locale of the email, `en` by default, passed to the event: a language, optionally with its region (`it`, `pt_BR`). |
| `-u`, `--url` | The absolute URL of the page of the app where the password is renewed, passed to the event. |

```
# crontab
0 3 * * * cd /srv/app && bin/console shq:user:password:expire -a -u https://acme.example/password/renew
```

```console
$ bin/console shq:user:password:force-renew -a

 [OK] 1250 users have to renew their password.
```
