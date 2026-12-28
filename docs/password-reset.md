# Password reset

A user who forgot the password asks for a reset, receives a link with a token, opens it and sets a new password. The bundle creates, checks and deletes the token; the app owns the pages, the routes and the email.

The flow needs:

1. an entity for the tokens;
2. three pages: the request, the "check your email" page, the new password;
3. a listener that sends the link.

## 1. The token entity

It implements `PasswordResetTokenInterface`, uses `PasswordResetTokenTrait` (selector, hashed token, request and expiry dates) and must use the bundle's `PasswordResetTokenRepository`. Its class is `App\Entity\PasswordResetToken` unless `shq_users.password.reset_request.token_class` says otherwise (see [Configuration](configuration.md)).

```php
// src/Entity/PasswordResetToken.php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenTrait;
use SerendipityHQ\Bundle\UsersBundle\Repository\PasswordResetTokenRepository;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: PasswordResetTokenRepository::class)]
#[ORM\Table(name: 'users_password_reset_tokens')]
class PasswordResetToken implements PasswordResetTokenInterface
{
    use PasswordResetTokenTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    public function __construct(
        #[ORM\ManyToOne(targetEntity: User::class)]
        #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
        private UserInterface $user,
    ) {
    }

    public function getUser(): UserInterface
    {
        return $this->user;
    }
}
```

Without this entity the flow is off: its methods throw `PasswordResetTokenClassNotImplemented`.

## 2. The pages

The forms come from `PasswordHelper`, and `PasswordResetFormHandler` reads them and keeps the session; they post to routes with fixed names (`SerendipityHQ\Bundle\UsersBundle\Routes`): `user_password_reset_request` (`Routes::PASSWORD_RESET_REQUEST`) and `user_password_reset_reset_password` (`Routes::PASSWORD_RESET_RESET`). The bundle uses the session to remember a request and the token between pages.

`PasswordResetHelper` handles that session: inject it on its own. With a single provider it is autowired by its type; with more, by the name of the argument, as the [managers](users-manager.md) are: `PasswordResetHelper $adminsPasswordResetHelper`. `PasswordResetPolicy` holds the rules of the reset, the same for every provider: how long a token is valid, how often a user can ask for one, how long an expired one is kept.

```php
// src/Controller/PasswordResetController.php
namespace App\Controller;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetException;
use SerendipityHQ\Bundle\UsersBundle\Form\PasswordResetFormHandler;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordManager;
use SerendipityHQ\Bundle\UsersBundle\Routes;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PasswordResetController extends AbstractController
{
    public function __construct(
        private readonly PasswordManager $passwordManager,
        private readonly PasswordResetFormHandler $passwordResetFormHandler,
        private readonly PasswordResetHelper $passwordResetHelper,
        private readonly PasswordResetPolicy $passwordResetPolicy,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('/password-reset', name: Routes::PASSWORD_RESET_REQUEST)]
    public function request(Request $request): Response
    {
        $form = $this->passwordManager->getPasswordHelper()->createFormPasswordResetRequest();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Null when no user has that identifier: say nothing different, to not disclose who is registered.
                $reset = $this->passwordResetFormHandler->handleResetRequest($form);
                $this->entityManager->flush();

                // Only now the link can leave: see "Sending the link" below.
                if (null !== $reset) {
                    $this->passwordManager->dispatchRequestedReset($reset);
                }
            } catch (PasswordResetException) {
                // Too many requests: see "Throttling" below.
            }

            return $this->redirectToRoute('user_password_reset_check_email');
        }

        return $this->render('password_reset/request.html.twig', ['form' => $form]);
    }

    #[Route('/password-reset/check-email', name: 'user_password_reset_check_email')]
    public function checkEmail(): Response
    {
        if (false === $this->passwordResetHelper->canAccessPageCheckYourEmail()) {
            return $this->redirectToRoute(Routes::PASSWORD_RESET_REQUEST);
        }

        return $this->render('password_reset/check_email.html.twig', [
            'tokenLifetime' => $this->passwordResetPolicy->getTokenLifetime(),
        ]);
    }

    #[Route('/password-reset/reset/{token}', name: Routes::PASSWORD_RESET_RESET)]
    public function reset(Request $request, ?string $token = null): Response
    {
        if (null !== $token) {
            // Keep the token out of the URL, so that the page cannot leak it.
            $this->passwordResetHelper->storeTokenInSession($token);

            return $this->redirectToRoute(Routes::PASSWORD_RESET_RESET);
        }

        $token = $this->passwordResetHelper->getTokenFromSession();
        if (null === $token) {
            // Opened without a token, after the reset was done, or with an expired session.
            return $this->redirectToRoute(Routes::PASSWORD_RESET_REQUEST);
        }

        try {
            $this->passwordManager->findUserByPublicToken($token);
        } catch (PasswordResetException) {
            $this->addFlash('error', 'The link is not valid any more: ask for a new one.');

            return $this->redirectToRoute(Routes::PASSWORD_RESET_REQUEST);
        }

        $form = $this->passwordManager->getPasswordHelper()->createFormPasswordReset();
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Deletes the token, cleans the session and sets the new plain password: the flush hashes it.
            $this->passwordResetFormHandler->handleReset($token, $form);
            $this->entityManager->flush();

            return $this->redirectToRoute('app_login');
        }

        return $this->render('password_reset/reset.html.twig', ['form' => $form]);
    }
}
```

The request form has one field, named after the provider's property (`email` in the examples); the reset form has `plainPassword`, the new password twice.

```twig
{# templates/password_reset/request.html.twig #}
{{ form_start(form) }}
    {{ form_row(form.email) }}
    <button>Send me the link</button>
{{ form_end(form) }}
```

## An API, without forms and without a session

An app whose frontend talks to it in JSON, behind stateless firewalls, has no pages and no session to keep the request and the token in. It calls `PasswordManager` alone, whose methods take plain values and touch no session — `PasswordResetFormHandler` builds the pages above on them:

- `PasswordManager::requestReset(string $userIdentifier): ?RequestedPasswordReset` creates the token, and returns null when no user has that identifier;
- `PasswordManager::dispatchRequestedReset(RequestedPasswordReset $reset)`, called once the app saved, dispatches `PasswordResetTokenCreatedEvent`;
- `PasswordManager::resetPassword(string $publicToken, string $plainPassword)` checks the token, deletes it, sets the new plain password and returns the user; it throws a `PasswordResetException` when the token is unknown, expired or not valid.

```php
#[Route('/auth/password/request-reset', methods: ['POST'])]
public function requestReset(#[MapRequestPayload] PasswordResetRequest $request): JsonResponse
{
    try {
        $reset = $this->passwordManager->requestReset($request->email);
        $this->entityManager->flush();

        if (null !== $reset) {
            $this->passwordManager->dispatchRequestedReset($reset);
        }
    } catch (PasswordResetRequestException) {
        // Too many requests: answer as for any other, to disclose nothing.
    }

    // The same answer whether the user exists or not.
    return new JsonResponse(null, Response::HTTP_ACCEPTED);
}

#[Route('/auth/password/reset', methods: ['POST'])]
public function reset(#[MapRequestPayload] PasswordReset $request): JsonResponse
{
    try {
        $user = $this->passwordManager->resetPassword($request->token, $request->password);
    } catch (PasswordResetException) {
        return new JsonResponse(['message' => 'PASSWORD_RESET_TOKEN_INVALID'], Response::HTTP_BAD_REQUEST);
    }

    // The flush hashes the new password.
    $this->entityManager->flush();

    // Null unless the configuration says a reset signs the user in: see below.
    return $this->passwordManager->signInAfterReset($user) ?? new JsonResponse(null, Response::HTTP_NO_CONTENT);
}
```

The link the listener sends then points at a page of the frontend, which posts the token and the new password.

## Signing in after the reset

By default a reset signs nobody in: the user signs in with the new password, which proves it was written as meant and that it works. An app that prefers to let the user in at once enables it, naming the firewall the user signs in to:

```yaml
# config/packages/shq_users.yaml
shq_users:
    password:
        reset_request:
            then_sign_in:
                firewall: api_login
                # Only when the firewall has more than one authenticator.
                authenticator: json_login
```

`PasswordManager::signInAfterReset($user)` then signs the user in through Symfony's `Security::login()`, and returns what the authenticator of that firewall answers at any sign-in: the JWT of an API, the redirect of a form login. It returns null when signing in is off. The user checkers of that firewall run, so a deactivated user is still refused.

## 3. Sending the link

A reset takes two steps, with the app's `flush()` between them. `requestReset()`, and so `handleResetRequest()`, creates the token and returns a `RequestedPasswordReset`; `dispatchRequestedReset()` dispatches `PasswordResetTokenCreatedEvent` with the user, the public token and when it expires, and a listener sends the link. **Without the second call no email leaves.** An email sent before the `flush()` would carry a link that does not work, were the saving to fail.

The `RequestedPasswordReset` and the event are the only places where the token is in clear: do not save them nor log them.

When the app keeps the log of the [Notifications](notifications.md), `requestReset()` records the email there, and the event carries its notification: passed to the factory, it is named in the email, and so marked sent or failed. Without the log, `getNotification()` is null and the email is sent all the same.

The bundle never sends emails, but `PasswordResetEmailFactory::create($email, $url, $expiresAt, $locale, $notification)` can write it: a Symfony `TemplatedEmail` addressed to `$email`, with the link and until when it works, in the locale asked, with no sender. The app adds the sender and sends it, or ignores the factory and writes its own. The bundle registers it only when `symfony/twig-bridge` and `symfony/mime` are installed.

```php
// src/EventListener/SendPasswordResetLink.php
namespace App\EventListener;

use SerendipityHQ\Bundle\UsersBundle\Email\PasswordResetEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordResetTokenCreatedEvent;
use SerendipityHQ\Bundle\UsersBundle\Routes;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AsEventListener]
final class SendPasswordResetLink
{
    public function __construct(
        private readonly PasswordResetEmailFactory $emailFactory,
        private readonly MailerInterface $mailer,
        private readonly UrlGeneratorInterface $urlGenerator,
    ) {
    }

    public function __invoke(PasswordResetTokenCreatedEvent $event): void
    {
        $url   = $this->urlGenerator->generate(Routes::PASSWORD_RESET_RESET, ['token' => $event->getPublicToken()], UrlGeneratorInterface::ABSOLUTE_URL);
        $email = $this->emailFactory->create($event->getUser()->getEmail(), $url, $event->getExpiresAt(), notification: $event->getNotification());

        $this->mailer->send($email->from('noreply@acme.example'));
    }
}
```

The text part and the HTML part come from Twig templates the configuration can replace, each optional: `shq_users.password.reset_text_template` (the bundle's plain text one by default) and `shq_users.password.reset_html_template` (none by default). A template receives `url`, `expires_at` and `locale`. The texts are translated in six languages, in the domain `shq_users`, under `password_reset`.

When the token cannot be created, `PasswordResetTokenCreationFailedEvent` carries the exception instead, and `requestReset()` returns null.

## The token and its services

The link carries a `PasswordResetTokenPublic`: a random selector, which finds the stored token, and a random verifier, of which the stored token keeps only a hash. Three services handle it, each replaceable or decorable:

- `PasswordReset\TokenGenerator` (`TokenGeneratorInterface`) creates the selector and the verifier and activates the stored token with the hash;
- `PasswordReset\TokenValidator` (`TokenValidatorInterface`) checks the token of a link against the stored one;
- `PasswordReset\TokenEncoder` turns the token into the string of the link and back.

The generator and the validator exist once per provider, as `shq_users.password_reset.token_generator.<provider>` and `shq_users.password_reset.token_validator.<provider>`: decorate them by these ids. To store more about a request, extend the entity of the tokens.

## Throttling

Before creating a token, `requestReset()` checks the tokens of the user still valid:

- with `max_active_tokens` of them or more, it throws `PasswordResetTokenTooMuchStillActive`;
- when the last request is younger than `min_time_between_tokens` seconds, it throws `PasswordResetTokenTooMuchFastRequests`.

Both extend `PasswordResetRequestException`. The message never says how long to wait, to disclose nothing.

## Cleaning the old tokens

A password set by `resetPassword()` is a valid one: when the user implements `HasPasswordRenewalInterface`, the reset also ends a [renewal](password-renewal.md) it was asked for.

A used token is deleted by `resetPassword()`. The expired ones stay until `PasswordManager::cleanExpiredTokens()` deletes those expired longer ago than `lifespan` (see [Configuration](configuration.md)); it returns how many it deleted. Call it from a scheduled job, for example a command run by a cron:

```php
#[AsCommand('app:password-reset:clean')]
final class CleanPasswordResetTokensCommand extends Command
{
    public function __construct(private readonly PasswordManager $passwordManager)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(sprintf('%d tokens deleted.', $this->passwordManager->cleanExpiredTokens()));

        return self::SUCCESS;
    }
}
```
