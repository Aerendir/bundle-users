# Passwords

## Hashing

For a user that implements `HasPlainPasswordInterface`, the bundle registers a Doctrine listener, `UserEncodePasswordListener`, on the `preFlush` of the user entity. When the user has a plain password, the listener hashes it with the hasher Symfony's security configures for that user, checks the hash against it, and sets it with `setPassword()`. When there is no plain password, it does nothing: other fields of the user may have changed.

So anywhere the app sets a plain password, a flush is enough:

```php
$user->setPlainPassword('a-new-password');
$entityManager->flush(); // the hash is now in $user->getPassword()
```

The hasher comes from `security.yaml`:

```yaml
security:
    password_hashers:
        Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface: 'auto'
```

When the user implements `HasPasswordRenewalInterface`, the listener also records when the password changed: see [Password renewal](password-renewal.md).

The plain password stays on the user until the app clears it: the bundle never calls `eraseCredentials()`, so the app can still use it, for example to show it once.

## `PasswordHelper`

`PasswordManager::getPasswordHelper()` gives the helper.

| Method | What it does |
|---|---|
| `encodePlainPassword(HasPlainPasswordInterface $user, ?string $plainPassword = null)` | Hashes the given password, or the user's plain one, and returns the hash. Throws `PasswordRequired` without a password and `PasswordEncodingError` when the hash does not verify. |
| `generatePlainPassword()` | A random password of 12 characters, for example for a user created by an admin. |
| `createFormPasswordChange(HasPlainPasswordInterface $user)` | The form to change the password, posted to the route `Routes::PASSWORD_CHANGE`. |
| `createFormPasswordResetRequest()` and `createFormPasswordReset()` | The forms of the [password reset](password-reset.md). |

## Changing the password

`UserPasswordChangeType` has two fields:

- `old_password`, not mapped, checked against the current password with Symfony's `UserPassword` constraint;
- `plainPassword`, a `ConfirmedPasswordType`: the new password twice, not blank, at most 4096 characters.

The form needs a route named `user_password_change` (`Routes::PASSWORD_CHANGE`), because the helper builds its action from it.

```php
// src/Controller/UserPasswordController.php
namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Routes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class UserPasswordController extends AbstractController
{
    public function __construct(
        private readonly PasswordManager $passwordManager,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/profile/password', name: Routes::PASSWORD_CHANGE)]
    #[IsGranted('ROLE_USER')]
    public function change(Request $request): Response
    {
        /** @var HasPlainPasswordInterface $user */
        $user = $this->getUser();
        $form = $this->passwordManager->getPasswordHelper()->createFormPasswordChange($user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // The form set the new plain password on the user: the flush hashes it.
            $this->entityManager->flush();

            return $this->redirectToRoute('user_profile');
        }

        return $this->render('user/password_change.html.twig', ['form' => $form]);
    }
}
```

```twig
{# templates/user/password_change.html.twig #}
{{ form(form) }}
```

## Translations

The labels and the errors of the forms are keys of the translation domain `shq_users`; the app translates them:

```yaml
# translations/shq_users.en.yaml
form:
    label:
        password_change:
            old_password:
                label: Current password
        confirmed_password:
            confirm_password: Repeat the new password
    password_change:
        new_password:
            label: New password
            error:
                mismatch: The two passwords are different.
    error:
        old_password:
            passwords_mismatch: The current password is wrong.
        confirmed_password:
            not_blank: Choose a password.
            too_long: The password is too long.
        primary:
            not_blank: Write your email.
```
