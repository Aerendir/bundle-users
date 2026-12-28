<?php

declare(strict_types=1);

/*
 * This file is part of the Serendipity HQ Users Bundle.
 *
 * Copyright (c) Adamo Aerendir Crespi <aerendir@serendipityhq.com>.
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Manager;

use Carbon\Carbon;
use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordResetTokenCreatedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetException;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenTooMuchFastRequests;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenTooMuchStillActive;
use SerendipityHQ\Bundle\UsersBundle\Form\PasswordResetFormHandler;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordHelper;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\RequestedPasswordReset;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\Notification;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\PasswordResetToken;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenValidator;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockFileSessionStorage;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class PasswordManagerTest extends KernelTestCase
{
    private EntityManagerInterface $entityManager;
    private PasswordHelper $passwordHelper;
    private PasswordResetHelper $passwordResetHelper;
    private TokenValidator $tokenValidator;

    protected function setUp(): void
    {
        self::bootKernel();
        $container           = self::getContainer();
        $this->entityManager = $container->get('doctrine')->getManager();
        // Purge tables to isolate tests
        $conn = $this->entityManager->getConnection();

        try {
            $conn->executeStatement('DELETE FROM password_reset_tokens');
        } catch (\Throwable $throwable) {
            // ignore if table does not exist yet
        }

        try {
            $conn->executeStatement('DELETE FROM users');
        } catch (\Throwable $throwable) {
            // ignore if table does not exist yet
        }

        // Build helpers manually as they are private services in tests
        $secUserProperty       = 'email';
        $passwordHasherFactory = $container->get('security.password_hasher_factory');
        $formFactory           = $container->get('form.factory');
        $router                = $container->get('router.default');
        $propertyAccessor      = $container->get('property_accessor');
        $requestStack          = $container->get('request_stack');
        $request               = new Request();
        $session               = new Session(new MockFileSessionStorage(sys_get_temp_dir()));
        $request->setSession($session);
        $requestStack->push($request);
        $appSecret = $container->getParameter('kernel.secret');

        $this->passwordHelper = new PasswordHelper($secUserProperty, $passwordHasherFactory, $formFactory, $router);

        self::assertIsString($appSecret);
        self::assertInstanceOf(PropertyAccessorInterface::class, $propertyAccessor);

        $tokenGenerator            = new TokenGenerator($appSecret, $propertyAccessor, $secUserProperty);
        $this->tokenValidator      = new TokenValidator($appSecret, $propertyAccessor, $secUserProperty);
        $this->passwordResetHelper = new PasswordResetHelper($tokenGenerator, $requestStack);
    }

    public function testHandleResetRequestSuccess(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('john@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $formFactory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $formFactory);
        $form = $formFactory->createBuilder()
            ->add('email')
            ->getForm();
        $form->submit(['email' => 'john@example.com']);

        self::assertInstanceOf(RequestedPasswordReset::class, $this->createFormHandler($manager)->handleResetRequest($form));

        // After success, the helper should allow access to the "check your email" page
        self::assertTrue($this->passwordResetHelper->canAccessPageCheckYourEmail());
    }

    public function testHandleResetRequestUserNotFoundReturnsFalse(): void
    {
        $manager = $this->createManager();

        $formFactory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $formFactory);
        $form = $formFactory->createBuilder()
            ->add('email')
            ->getForm();
        $form->submit(['email' => 'missing@example.com']);

        self::assertNull($this->createFormHandler($manager)->handleResetRequest($form));
    }

    public function testThrottlingTooManyActive(): void
    {
        $manager = $this->createManager(maxActive: 1);

        $user = (new User())->setEmail('alice@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Create an already active token
        $token  = new PasswordResetToken($user);
        $public = $this->passwordResetHelper->activateResetToken($token);
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $this->expectException(PasswordResetTokenTooMuchStillActive::class);
        $manager->requestReset('alice@example.com');
    }

    public function testThrottlingTooFast(): void
    {
        Carbon::setTestNow(new Carbon());
        $manager = $this->createManager(maxActive: 3, minSeconds: 180);

        $user = (new User())->setEmail('bob@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Create a very recent token
        $token = new PasswordResetToken($user);
        $this->passwordResetHelper->activateResetToken($token);
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $this->expectException(PasswordResetTokenTooMuchFastRequests::class);

        try {
            $manager->requestReset('bob@example.com');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function testLoadTokenAndValidateAndFindUser(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('chris@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Manually build a token with known selector/verifier
        $token       = new PasswordResetToken($user);
        $publicToken = $this->activate($token);
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        // The public token is the selector (20) followed by the verifier (20)
        self::assertSame(40, strlen($publicToken));

        $loaded = $manager->loadTokenFromPublicOne($publicToken);
        self::assertSame($token->getSelector(), $loaded->getSelector());

        // validate should not throw
        $manager->validateToken($publicToken, $loaded);

        // find user by token
        $foundUser = $manager->findUserByPublicToken($publicToken);
        self::assertSame($user->getUserIdentifier(), $foundUser->getUserIdentifier());
    }

    public function testLoadTokenFromPublicOneInvalidLength(): void
    {
        $manager = $this->createManager();
        $this->expectException(PasswordResetTokenInvalid::class);
        $manager->loadTokenFromPublicOne('short');
    }

    public function testValidateTokenExpiredThrows(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('dave@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $token = new PasswordResetToken($user);
        // Activate and then manually expire
        $this->passwordResetHelper->activateResetToken($token);
        $ref = new \ReflectionProperty(PasswordResetToken::class, 'expiresAt');
        $ref->setAccessible(true);
        $ref->setValue($token, new \DateTimeImmutable('-1 hour'));

        $selector    = 'aaaaaaaaaaaaaaaaaaaa';
        $verifier    = 'bbbbbbbbbbbbbbbbbbbb';
        $publicToken = $selector . $verifier; // 40 chars

        $this->expectException(PasswordResetTokenExpired::class);
        $manager->validateToken($publicToken, $token);
    }

    public function testHandleResetSetsPlainPassword(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('eve@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Create a valid token we can reference by public token
        $token       = new PasswordResetToken($user);
        $publicToken = $this->activate($token);
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $formFactory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $formFactory);
        $form = $formFactory->createBuilder()
            ->add(HasPlainPasswordInterface::FIELD_PLAIN_PASSWORD)
            ->getForm();
        $form->submit([HasPlainPasswordInterface::FIELD_PLAIN_PASSWORD => 'new-plain-pass']);

        $this->createFormHandler($manager)->handleReset($publicToken, $form);
        self::assertSame('new-plain-pass', $user->getPlainPassword());

        // handleReset calls deleteUsedToken, so token should be removed from EM (it is marked for removal)
        // But since we didn't flush in handleReset, it might still be in DB unless we flush.
        // In PasswordManager: $this->entityManager->remove($token);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $deletedToken = $this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['selector' => $token->getSelector()]);
        self::assertNull($deletedToken);
    }

    public function testHandleResetRequestWithAnIdentifierThatIsNotAStringReturnsFalse(): void
    {
        $manager = $this->createManager();

        $formFactory = self::getContainer()->get('form.factory');
        self::assertInstanceOf(FormFactoryInterface::class, $formFactory);
        $form = $formFactory->createBuilder()
            ->add('email')
            ->getForm();
        $form->submit([]);

        self::assertNull($this->createFormHandler($manager)->handleResetRequest($form));
        self::assertFalse($this->passwordResetHelper->canAccessPageCheckYourEmail());
    }

    public function testRequestResetCreatesTheTokenWithoutTouchingTheSession(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('api@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        self::assertInstanceOf(RequestedPasswordReset::class, $manager->requestReset('api@example.com'));
        $this->entityManager->flush();

        $tokens = $this->entityManager->getRepository(PasswordResetToken::class)->findBy(['user' => $user]);
        self::assertCount(1, $tokens);
        self::assertFalse($this->passwordResetHelper->canAccessPageCheckYourEmail());
    }

    public function testRequestResetForAnUnknownUserReturnsFalse(): void
    {
        $manager = $this->createManager();

        self::assertNull($manager->requestReset('nobody@example.com'));
    }

    public function testResetPasswordSetsThePasswordAndDeletesTheTokenWithoutTouchingTheSession(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('reset@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $token       = new PasswordResetToken($user);
        $publicToken = $this->activate($token);
        $this->entityManager->persist($token);
        $this->entityManager->flush();
        $this->passwordResetHelper->storeTokenInSession($publicToken);

        $resetUser = $manager->resetPassword($publicToken, 'new-plain-pass');
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertSame($user, $resetUser);
        self::assertSame('new-plain-pass', $user->getPlainPassword());
        self::assertNull($this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['selector' => $token->getSelector()]));
        self::assertSame($publicToken, $this->passwordResetHelper->getTokenFromSession());
    }

    public function testResetPasswordWithAnUnknownTokenThrows(): void
    {
        $manager = $this->createManager();

        $this->expectException(PasswordResetException::class);

        $manager->resetPassword(str_repeat('a', 64), 'new-plain-pass');
    }

    public function testCleanExpiredTokens(): void
    {
        $manager = $this->createManager(lifespan: '1 hour');

        $user = (new User())->setEmail('clean@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);

        // Valid token
        $token1 = new PasswordResetToken($user);
        $token1->activate(new \DateTimeImmutable('+1 hour'), 'sel11111111111111111', 'hash1');

        // Expired token
        $token2 = new PasswordResetToken($user);
        $token2->activate(new \DateTimeImmutable('-1 hour'), 'sel22222222222222222', 'hash2');

        $this->entityManager->persist($token1);
        $this->entityManager->persist($token2);
        $this->entityManager->flush();

        $removedCount = $manager->cleanExpiredTokens();

        // It should remove token2
        self::assertSame(1, $removedCount);

        $this->entityManager->clear();
        self::assertNotNull($this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['selector' => 'sel11111111111111111']));
        self::assertNull($this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['selector' => 'sel22222222222222222']));
    }

    public function testRemoveResetToken(): void
    {
        $manager = $this->createManager();
        $user    = (new User())->setEmail('remove@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);

        $token = new PasswordResetToken($user);
        $token->activate(new \DateTimeImmutable('+1 hour'), 'sel33333333333333333', 'hash3');
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $manager->removeResetToken($token);
        $this->entityManager->flush();
        $this->entityManager->clear();

        self::assertNull($this->entityManager->getRepository(PasswordResetToken::class)->findOneBy(['selector' => 'sel33333333333333333']));
    }

    public function testValidateTokenThrowsOnInvalidHash(): void
    {
        $manager = $this->createManager();

        $user = (new User())->setEmail('invalidhash@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $token     = new PasswordResetToken($user);
        $expiresAt = new \DateTimeImmutable('+1 hour');
        $selector  = str_repeat('e', 20);
        $verifier  = str_repeat('f', 20);
        // Set a wrong hash
        $token->activate($expiresAt, $selector, 'wrong-hash');
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $publicToken = $selector . $verifier;

        $this->expectException(PasswordResetTokenInvalid::class);
        $manager->validateToken($publicToken, $token);
    }

    public function testThrottlingLetsTheRequestThroughOnceTheWaitIsOver(): void
    {
        $manager = $this->createManager(maxActive: 3, minSeconds: 180);

        $user = (new User())->setEmail('patient@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $token = new PasswordResetToken($user);
        $this->passwordResetHelper->activateResetToken($token);
        $token->setRequestedAt(new \DateTimeImmutable('-600 seconds'));
        $this->entityManager->persist($token);
        $this->entityManager->flush();

        $reflection = new \ReflectionClass(PasswordManager::class);
        $method     = $reflection->getMethod('checkThrottling');

        self::assertNull($method->invoke($manager, $user));
    }

    public function testThrottlingMeasuresTheWaitFromTheNewestToken(): void
    {
        $manager = $this->createManager(maxActive: 3, minSeconds: 180);

        $user = (new User())->setEmail('hasty@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $oldToken = new PasswordResetToken($user);
        $this->passwordResetHelper->activateResetToken($oldToken);
        $oldToken->setRequestedAt(new \DateTimeImmutable('-600 seconds'));
        $this->entityManager->persist($oldToken);

        $recentToken = new PasswordResetToken($user);
        $this->passwordResetHelper->activateResetToken($recentToken);
        $recentToken->setRequestedAt(new \DateTimeImmutable('-30 seconds'));
        $this->entityManager->persist($recentToken);
        $this->entityManager->flush();

        $reflection = new \ReflectionClass(PasswordManager::class);
        $method     = $reflection->getMethod('checkThrottling');

        $this->expectException(PasswordResetTokenTooMuchFastRequests::class);
        $method->invoke($manager, $user);
    }

    public function testThrottlingNoTokens(): void
    {
        $manager = $this->createManager();
        $user    = (new User())->setEmail('notokens@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        // Accessing private method via reflection
        $reflection = new \ReflectionClass(PasswordManager::class);
        $method     = $reflection->getMethod('checkThrottling');
        $method->setAccessible(true);

        self::assertNull($method->invoke($manager, $user));
    }

    public function testTheLinkLeavesOnlyOnceTheAppSavedAndNamesItsNotification(): void
    {
        $notificationManager = self::getContainer()->get(NotificationManager::class);
        self::assertInstanceOf(NotificationManager::class, $notificationManager);
        $manager = $this->createManager(notificationManager: $notificationManager);
        $events  = $this->listenToTheCreatedTokens();
        $user    = (new User())->setEmail('log@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $reset = $manager->requestReset('log@example.com');
        self::assertInstanceOf(RequestedPasswordReset::class, $reset);
        self::assertCount(0, $events);

        $this->entityManager->flush();
        $manager->dispatchRequestedReset($reset);

        self::assertCount(1, $events);
        $event = $events[0];
        self::assertInstanceOf(PasswordResetTokenCreatedEvent::class, $event);
        self::assertSame('log@example.com', $event->getUser()->getUserIdentifier());
        self::assertSame($reset->publicToken, $event->getPublicToken());
        self::assertSame($reset->expiresAt, $event->getExpiresAt());
        self::assertSame($reset->lifetime, $event->getLifetime());

        $notification = $event->getNotification();
        self::assertInstanceOf(Notification::class, $notification);
        self::assertNotNull($notification->getId());
        self::assertSame(NotificationTypeEnum::PasswordReset, $notification->getType());
        self::assertSame(['type' => 'password_reset', 'channel' => 'email'], $this->entityManager->getConnection()->fetchAssociative('SELECT type, channel FROM notifications WHERE id = ?', [$notification->getId()]));
        self::assertNull($notification->getReference());
        self::assertSame($event->getUser(), $notification->getUser());
    }

    public function testAnAppThatKeepsNoLogGetsTheLinkAllTheSame(): void
    {
        $notificationManager = new NotificationManager($this->entityManager, new EventDispatcher(), null);
        $manager             = $this->createManager(notificationManager: $notificationManager);
        $events              = $this->listenToTheCreatedTokens();
        $user                = (new User())->setEmail('nolog@example.com');
        $user->setPassword('secret');
        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $reset = $manager->requestReset('nolog@example.com');
        self::assertInstanceOf(RequestedPasswordReset::class, $reset);
        $this->entityManager->flush();
        $manager->dispatchRequestedReset($reset);

        $event = $events[0];
        self::assertInstanceOf(PasswordResetTokenCreatedEvent::class, $event);
        self::assertNull($event->getNotification());
    }

    public function testAResetSignsNobodyInByDefault(): void
    {
        $manager = $this->createManager();

        self::assertNull($manager->signInAfterReset((new User())->setEmail('in@example.com')));
    }

    public function testAResetSignsTheUserInThroughTheFirewallConfigured(): void
    {
        $user     = (new User())->setEmail('in@example.com');
        $response = new Response('signed in');
        $security = $this->createMock(Security::class);
        $security->expects(self::once())->method('login')->with($user, 'json_login', 'api_login')->willReturn($response);

        $manager = $this->createManager(security: $security, signInFirewall: 'api_login', signInAuthenticator: 'json_login');

        self::assertSame($response, $manager->signInAfterReset($user));
    }

    /**
     * @return \ArrayObject<int, PasswordResetTokenCreatedEvent>
     */
    private function listenToTheCreatedTokens(): \ArrayObject
    {
        /** @var \ArrayObject<int, PasswordResetTokenCreatedEvent> $events */
        $events     = new \ArrayObject();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        self::assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(PasswordResetTokenCreatedEvent::class, static function (PasswordResetTokenCreatedEvent $event) use ($events): void {
            $events->append($event);
        });

        return $events;
    }

    /**
     * Activates the token and returns the string of its link.
     */
    private function activate(PasswordResetToken $token): string
    {
        $public  = $this->passwordResetHelper->activateResetToken($token);
        $encoder = new TokenEncoder();

        return $encoder->encode($public);
    }

    private function createFormHandler(PasswordManager $manager): PasswordResetFormHandler
    {
        return new PasswordResetFormHandler($manager, $this->passwordResetHelper, 'email');
    }

    private function createManager(int $maxActive = 3, int $minSeconds = 180, string $lifespan = '3 week', ?Security $security = null, ?string $signInFirewall = null, ?string $signInAuthenticator = null, ?NotificationManager $notificationManager = null): PasswordManager
    {
        return new PasswordManager(
            User::class,
            'email',
            $this->entityManager,
            self::getContainer()->get('event_dispatcher'),
            $this->passwordHelper,
            $this->passwordResetHelper,
            new PasswordResetPolicy(maxActiveTokens: $maxActive, minTimeBetweenTokens: $minSeconds, expiredTokensLifespan: $lifespan),
            new TokenEncoder(),
            $this->tokenValidator,
            PasswordResetToken::class,
            null,
            $security,
            $signInFirewall,
            $signInAuthenticator,
            $notificationManager,
        );
    }
}
