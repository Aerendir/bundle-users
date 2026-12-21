# Activation

A user can be active or deactivated: a deactivated user cannot log in. The state is a state machine of Symfony's Workflow component, `shq_users_activation`, which the bundle adds to the framework's configuration by itself.

| Place | Meaning |
|---|---|
| `active` | The user can log in. A new user starts here. |
| `deactivated` | The user cannot log in. |

| Transition | From | To |
|---|---|---|
| `deactivate` | `active` | `deactivated` |
| `activate` | `deactivated` | `active` |

The names are constants of `SerendipityHQ\Bundle\UsersBundle\Workflow\Activation`.

## The user

The user implements `HasActivationInterface` and uses `HasActivationTrait`, which stores the place in the column `activationState`. See [The user entity](user-entity.md).

## Changing the state

`ActivationManager` applies the transitions. It does not flush: the controller or the command that uses it saves the user.

```php
use SerendipityHQ\Bundle\UsersBundle\Manager\ActivationManager;

final class AdminUsersController extends AbstractController
{
    public function __construct(
        private readonly ActivationManager $activationManager,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/admin/users/{id}/deactivate', methods: ['POST'])]
    public function deactivate(User $user): Response
    {
        $canDeactivate = $this->activationManager->canDeactivate($user);
        if (false === $canDeactivate) {
            return $this->redirectToRoute('admin_users');
        }

        $this->activationManager->deactivate($user);
        $this->entityManager->flush();

        return $this->redirectToRoute('admin_users');
    }
}
```

| Method | What it does |
|---|---|
| `canActivate($user)`, `canDeactivate($user)` | Whether the transition can be applied. |
| `activate($user)`, `deactivate($user)` | Apply it; they throw the Workflow component's exception when it cannot be applied. |

From the console, `shq:user:activate` and `shq:user:deactivate` do the same: see [Commands](commands.md).

## Refusing the login of a deactivated user

`UserActivationStatusChecker` is a Symfony user checker: once the credentials are verified, it refuses a deactivated user with `UserDeactivated`, a `DisabledException`. The bundle registers it as a service but puts it on no firewall: the app chooses to.

With one checker, set it on the firewall:

```yaml
# config/packages/security.yaml
security:
    firewalls:
        main:
            user_checker: SerendipityHQ\Bundle\UsersBundle\Security\UserActivationStatusChecker
```

With more checkers, tag each one for the firewall and use the chain Symfony builds for it:

```yaml
# config/services.yaml
services:
    SerendipityHQ\Bundle\UsersBundle\Security\UserActivationStatusChecker:
        tags:
            - { name: security.user_checker.main }

# config/packages/security.yaml
security:
    firewalls:
        main:
            user_checker: security.user_checker.chain.main
```

The checker runs for every authenticator of the firewall: a form login, a JSON login, a token.

## Telling the user

`UserDeactivated` reaches the login's failure handler as any other authentication exception: the app decides what to show.

```php
use SerendipityHQ\Bundle\UsersBundle\Exception\UserDeactivated;

if ($exception instanceof UserDeactivated) {
    return new JsonResponse(['error' => 'user_deactivated'], Response::HTTP_FORBIDDEN);
}
```
