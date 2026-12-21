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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalPendingEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordRenewalForced;
use SerendipityHQ\Bundle\UsersBundle\Security\MagicLink\MagicLinkLogin;
use SerendipityHQ\Bundle\UsersBundle\Security\UserPasswordRenewalStatusChecker;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserPasswordRenewalStatusCheckerTest extends TestCase
{
    public function testAValidPasswordPassesWithoutEvent(): void
    {
        $dispatcher = new EventDispatcher();
        $events     = [];
        $dispatcher->addListener(PasswordRenewalPendingEvent::class, static function (PasswordRenewalPendingEvent $event) use (&$events): void {
            $events[] = $event;
        });
        $checker = new UserPasswordRenewalStatusChecker($dispatcher, new MagicLinkLogin());
        $user    = new User();

        $checker->checkPreAuth($user);
        $checker->checkPostAuth($user);

        $this->assertSame([], $events);
    }

    public function testDuringTheGracePeriodTheUserEntersAndTheAppIsTold(): void
    {
        $dispatcher = new EventDispatcher();
        $events     = [];
        $dispatcher->addListener(PasswordRenewalPendingEvent::class, static function (PasswordRenewalPendingEvent $event) use (&$events): void {
            $events[] = $event;
        });
        $checker  = new UserPasswordRenewalStatusChecker($dispatcher, new MagicLinkLogin());
        $user     = $this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, new \DateTimeImmutable('+1 day'));

        $checker->checkPreAuth($user);
        $checker->checkPostAuth($user);

        $this->assertCount(1, $events);
        $this->assertSame($user, $events[0]->getUser());
        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $events[0]->getReason());
        $this->assertSame($user->getPasswordRenewalDeadline(), $events[0]->getDeadline());
    }

    public function testAnExpiredPasswordIsRefusedAfterTheGracePeriod(): void
    {
        $user = $this->createUser(PasswordRenewal::PLACE_EXPIRED, new \DateTimeImmutable('-1 minute'));

        try {
            (new UserPasswordRenewalStatusChecker(new EventDispatcher(), new MagicLinkLogin()))->checkPreAuth($user);
            $this->fail('An expired password must be refused after its grace period.');
        } catch (PasswordExpired $passwordExpired) {
            $this->assertSame($user, $passwordExpired->getUser());
        }
    }

    public function testAForcedRenewalWithoutGraceIsRefused(): void
    {
        $user = $this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, null);

        $this->expectException(PasswordRenewalForced::class);
        (new UserPasswordRenewalStatusChecker(new EventDispatcher(), new MagicLinkLogin()))->checkPreAuth($user);
    }

    public function testAUserWithoutPasswordRenewalPasses(): void
    {
        $user    = new InMemoryUser('test', null);
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), new MagicLinkLogin());

        $checker->checkPreAuth($user);
        $checker->checkPostAuth($user);

        $this->assertSame('test', $user->getUserIdentifier());
    }

    public function testAMagicLinkLoginIsRefusedByDefault(): void
    {
        $magicLinkLogin = new MagicLinkLogin();
        $magicLinkLogin->markMagicLinkLogin();
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), $magicLinkLogin);

        $this->expectException(PasswordExpired::class);
        $checker->checkPreAuth($this->createUser(PasswordRenewal::PLACE_EXPIRED, null));
    }

    public function testAMagicLinkLoginPassesWhenTheRenewalIsNotForcedOnIt(): void
    {
        $magicLinkLogin = new MagicLinkLogin();
        $magicLinkLogin->markMagicLinkLogin();
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), $magicLinkLogin, false);
        $user    = $this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, null);

        $checker->checkPreAuth($user);

        $this->assertTrue($user->isPasswordRenewalRequired());
    }

    public function testALoginWithThePasswordIsRefusedEvenWhenTheRenewalIsNotForcedOnMagicLinks(): void
    {
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), new MagicLinkLogin(), false);

        $this->expectException(PasswordExpired::class);
        $checker->checkPreAuth($this->createUser(PasswordRenewal::PLACE_EXPIRED, null));
    }

    private function createUser(string $state, ?\DateTimeImmutable $deadline): User
    {
        $user = new User();
        $user->setPasswordRenewalState($state);
        $user->setPasswordRenewalDeadline($deadline);

        return $user;
    }
}
