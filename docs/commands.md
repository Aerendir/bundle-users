# Commands

Every command takes the user's unique (the value of the provider's property) and the option `--provider` (`-p`), needed only when `security.yaml` has more than one provider.

| Command | Arguments | What it does |
|---|---|---|
| `shq:user:create` | `<unique> <pass>` | Creates a user with that password. |
| `shq:user:activate` | `<unique>` | Activates the user. |
| `shq:user:deactivate` | `<unique>` | Deactivates the user. |
| `shq:user:role:add` | `<unique> <roles>...` | Adds one or more roles to the user. |
| `shq:user:role:rem` | `<unique> <roles>...` | Removes one or more roles from the user. |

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
