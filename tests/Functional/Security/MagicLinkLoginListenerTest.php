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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Security;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\EmailConfirmationManager;
use SerendipityHQ\Bundle\UsersBundle\Security\MagicLink\MagicLinkLogin;
use SerendipityHQ\Bundle\UsersBundle\Security\MagicLink\MagicLinkLoginListener;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationFailureHandlerInterface;
use Symfony\Component\Security\Http\Authentication\AuthenticationSuccessHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Debug\TraceableAuthenticator;
use Symfony\Component\Security\Http\Authenticator\LoginLinkAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;
use Symfony\Component\Security\Http\HttpUtils;
use Symfony\Component\Security\Http\LoginLink\LoginLinkHandlerInterface;

final class MagicLinkLoginListenerTest extends KernelTestCase
{
    public function testAMagicLinkLoginConfirmsTheEmailAndSavesItWhenTheLoginSucceeds(): void
    {
        $user           = $this->createUser();
        $magicLinkLogin = new MagicLinkLogin();
        $entityManager  = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');

        $listener      = $this->createListener($magicLinkLogin, $entityManager);
        $authenticator = $this->createLoginLinkAuthenticator();
        $passport      = $this->createPassport($user);

        $listener->onCheckPassport(new CheckPassportEvent($authenticator, $passport));
        $listener->onLoginSuccess($this->createLoginSuccessEvent($authenticator, $passport));

        $this->assertTrue($magicLinkLogin->isMagicLinkLogin());
        $this->assertTrue($user->isEmailConfirmed());
    }

    public function testAMagicLinkLoginIsRecognisedAlsoInDebug(): void
    {
        $user           = $this->createUser();
        $magicLinkLogin = new MagicLinkLogin();
        $listener       = $this->createListener($magicLinkLogin, $this->createMock(EntityManagerInterface::class));
        $authenticator  = new TraceableAuthenticator($this->createLoginLinkAuthenticator());

        $listener->onCheckPassport(new CheckPassportEvent($authenticator, $this->createPassport($user)));

        $this->assertTrue($magicLinkLogin->isMagicLinkLogin());
        $this->assertTrue($user->isEmailConfirmed());
    }

    public function testAnotherLoginChangesNothing(): void
    {
        $user           = $this->createUser();
        $magicLinkLogin = new MagicLinkLogin();
        $entityManager  = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $listener      = $this->createListener($magicLinkLogin, $entityManager);
        $authenticator = $this->createMock(AuthenticatorInterface::class);
        $passport      = $this->createPassport($user);

        $listener->onCheckPassport(new CheckPassportEvent($authenticator, $passport));
        $listener->onLoginSuccess($this->createLoginSuccessEvent($authenticator, $passport));

        $this->assertFalse($magicLinkLogin->isMagicLinkLogin());
        $this->assertFalse($user->isEmailConfirmed());
    }

    public function testAnEmailAlreadyConfirmedIsNotSavedAgain(): void
    {
        $user = $this->createUser();
        $user->setEmailConfirmationState('confirmed');
        $magicLinkLogin = new MagicLinkLogin();
        $entityManager  = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        $listener      = $this->createListener($magicLinkLogin, $entityManager);
        $authenticator = $this->createLoginLinkAuthenticator();
        $passport      = $this->createPassport($user);

        $listener->onCheckPassport(new CheckPassportEvent($authenticator, $passport));
        $listener->onLoginSuccess($this->createLoginSuccessEvent($authenticator, $passport));

        $this->assertTrue($magicLinkLogin->isMagicLinkLogin());
    }

    private function createUser(): User
    {
        $user = new User();
        $user->setEmail('jane@example.com');

        return $user;
    }

    private function createListener(MagicLinkLogin $magicLinkLogin, EntityManagerInterface $entityManager): MagicLinkLoginListener
    {
        self::bootKernel();
        $emailConfirmationManager = self::getContainer()->get(EmailConfirmationManager::class);
        $this->assertInstanceOf(EmailConfirmationManager::class, $emailConfirmationManager);

        return new MagicLinkLoginListener($magicLinkLogin, $emailConfirmationManager, $entityManager);
    }

    private function createLoginLinkAuthenticator(): LoginLinkAuthenticator
    {
        $loginLinkHandler = $this->createMock(LoginLinkHandlerInterface::class);
        $successHandler   = $this->createMock(AuthenticationSuccessHandlerInterface::class);
        $failureHandler   = $this->createMock(AuthenticationFailureHandlerInterface::class);

        return new LoginLinkAuthenticator($loginLinkHandler, new HttpUtils(), $successHandler, $failureHandler, ['check_route' => 'login_check']);
    }

    private function createPassport(User $user): Passport
    {
        $userBadge = new UserBadge('jane@example.com', static fn (): User => $user);

        return new SelfValidatingPassport($userBadge);
    }

    private function createLoginSuccessEvent(AuthenticatorInterface $authenticator, Passport $passport): LoginSuccessEvent
    {
        $token = $this->createMock(TokenInterface::class);

        return new LoginSuccessEvent($authenticator, $passport, $token, new Request(), null, 'main');
    }
}
