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
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordExpiryPolicy;
use SerendipityHQ\Bundle\UsersBundle\Security\UserPasswordRenewalStatusChecker;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserPasswordRenewalStatusCheckerTest extends TestCase
{
    public function testAPasswordThatNeverExpiresPassesWithoutEvent(): void
    {
        [$checker, $events] = $this->createChecker();

        $checker->checkPostAuth(new User());

        $this->assertSame([], $events->getArrayCopy());
    }

    public function testAPasswordFarFromItsExpiryPassesWithoutEvent(): void
    {
        [$checker, $events] = $this->createChecker('14 days');

        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_VALID, new \DateTimeImmutable('+30 days')));

        $this->assertSame([], $events->getArrayCopy());
    }

    public function testWithinTheWarningPeriodTheUserEntersAndTheAppIsTold(): void
    {
        [$checker, $events] = $this->createChecker('14 days');
        $user               = $this->createUser(PasswordRenewal::PLACE_VALID, new \DateTimeImmutable('+7 days'));

        $checker->checkPostAuth($user);

        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertInstanceOf(PasswordRenewalPendingEvent::class, $event);
        $this->assertSame($user, $event->getUser());
        $this->assertSame(PasswordRenewal::PLACE_EXPIRED, $event->getReason());
        $this->assertSame($user->getPasswordExpiresAt(), $event->getExpiresAt());
    }

    public function testWithoutAWarningPeriodNobodyIsToldBeforeTheExpiry(): void
    {
        [$checker, $events] = $this->createChecker();

        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_VALID, new \DateTimeImmutable('+1 day')));

        $this->assertSame([], $events->getArrayCopy());
    }

    public function testBeforeTheDateOfAForcedRenewalTheUserEntersAndIsTold(): void
    {
        [$checker, $events] = $this->createChecker();
        $user               = $this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, new \DateTimeImmutable('+30 days'));

        $checker->checkPostAuth($user);

        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertInstanceOf(PasswordRenewalPendingEvent::class, $event);
        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $event->getReason());
    }

    public function testAPasswordIsRefusedFromItsExpiryOnEvenIfItsStateIsStillValid(): void
    {
        [$checker] = $this->createChecker('14 days');
        $user      = $this->createUser(PasswordRenewal::PLACE_VALID, new \DateTimeImmutable('-1 minute'));

        try {
            $checker->checkPostAuth($user);
            $this->fail('A password must be refused from its expiry on.');
        } catch (PasswordExpired $passwordExpired) {
            $this->assertSame($user, $passwordExpired->getUser());
        }
    }

    public function testAForcedRenewalIsRefusedFromItsDateOn(): void
    {
        [$checker] = $this->createChecker();

        $this->expectException(PasswordRenewalForced::class);
        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, new \DateTimeImmutable('-1 minute')));
    }

    public function testAPasswordToRenewWithoutADateIsRefused(): void
    {
        [$checker] = $this->createChecker();

        $this->expectException(PasswordExpired::class);
        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_EXPIRED, null));
    }

    public function testAUserWithoutPasswordRenewalPasses(): void
    {
        $user      = new InMemoryUser('test', null);
        [$checker] = $this->createChecker();

        $checker->checkPostAuth($user);

        $this->assertSame('test', $user->getUserIdentifier());
    }

    public function testAMagicLinkLoginIsRefusedByDefault(): void
    {
        $magicLinkLogin = new MagicLinkLogin();
        $magicLinkLogin->markMagicLinkLogin();
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), $magicLinkLogin);

        $this->expectException(PasswordExpired::class);
        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_EXPIRED, new \DateTimeImmutable('-1 minute')));
    }

    public function testAMagicLinkLoginPassesWhenTheRenewalIsNotForcedOnIt(): void
    {
        $magicLinkLogin = new MagicLinkLogin();
        $magicLinkLogin->markMagicLinkLogin();
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), $magicLinkLogin, false);
        $user    = $this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, new \DateTimeImmutable('-1 minute'));

        $checker->checkPostAuth($user);

        $this->assertTrue($user->isPasswordRenewalRequired());
    }

    public function testALoginWithThePasswordIsRefusedEvenWhenTheRenewalIsNotForcedOnMagicLinks(): void
    {
        $checker = new UserPasswordRenewalStatusChecker(new EventDispatcher(), new MagicLinkLogin(), false);

        $this->expectException(PasswordExpired::class);
        $checker->checkPostAuth($this->createUser(PasswordRenewal::PLACE_EXPIRED, new \DateTimeImmutable('-1 minute')));
    }

    /**
     * @return array{0: UserPasswordRenewalStatusChecker, 1: \ArrayObject<int, object>}
     */
    private function createChecker(?string $warningPeriod = null): array
    {
        $dispatcher = new EventDispatcher();
        /** @var \ArrayObject<int, object> $events */
        $events = new \ArrayObject();
        $dispatcher->addListener(PasswordRenewalPendingEvent::class, static function (PasswordRenewalPendingEvent $event) use ($events): void {
            $events->append($event);
        });

        return [new UserPasswordRenewalStatusChecker($dispatcher, new MagicLinkLogin(), true, new PasswordExpiryPolicy('90 days', $warningPeriod)), $events];
    }

    private function createUser(string $state, ?\DateTimeImmutable $expiresAt): User
    {
        $user = new User();
        $user->setPasswordRenewalState($state);
        $user->setPasswordExpiresAt($expiresAt);

        return $user;
    }
}
