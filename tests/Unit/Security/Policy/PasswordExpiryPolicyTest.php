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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Security\Policy;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordExpiryPolicy;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;

final class PasswordExpiryPolicyTest extends TestCase
{
    public function testAPasswordExpiresWhenItReachesTheMaxAge(): void
    {
        $policy    = new PasswordExpiryPolicy('90 days');
        $changedAt = new \DateTimeImmutable('2026-12-01 10:00:00');

        $this->assertEquals(new \DateTimeImmutable('2027-03-01 10:00:00'), $policy->calculateExpiresAt($changedAt));
    }

    public function testWithoutAMaxAgeAPasswordNeverExpires(): void
    {
        $this->assertNull((new PasswordExpiryPolicy())->calculateExpiresAt(new \DateTimeImmutable()));
    }

    public function testAPasswordIsExpiredFromItsExpiryOn(): void
    {
        $policy = new PasswordExpiryPolicy('90 days');
        $now    = new \DateTimeImmutable('2026-12-22 10:00:00');

        $this->assertTrue($policy->isExpired($this->createUser(PasswordRenewal::PLACE_VALID, $now), $now));
        $this->assertFalse($policy->isExpired($this->createUser(PasswordRenewal::PLACE_VALID, $now->modify('+1 second')), $now));
        $this->assertFalse($policy->isExpired($this->createUser(PasswordRenewal::PLACE_VALID, null), $now));
        $this->assertTrue($policy->isExpired($this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, null), $now));
    }

    public function testTheWarningStartsTheWarningPeriodBeforeTheExpiry(): void
    {
        $policy = new PasswordExpiryPolicy('90 days', '14 days');
        $now    = new \DateTimeImmutable('2026-12-22 10:00:00');

        $this->assertTrue($policy->isInWarningPeriod($this->createUser(PasswordRenewal::PLACE_VALID, $now->modify('+14 days')), $now));
        $this->assertFalse($policy->isInWarningPeriod($this->createUser(PasswordRenewal::PLACE_VALID, $now->modify('+14 days +1 second')), $now));
        $this->assertFalse($policy->isInWarningPeriod($this->createUser(PasswordRenewal::PLACE_VALID, $now), $now));
        $this->assertEquals($now->modify('+14 days'), $policy->calculateWarnedUntil($now));
    }

    public function testAForcedRenewalWarnsUntilItsDateWhateverTheWarningPeriod(): void
    {
        $policy = new PasswordExpiryPolicy('90 days');
        $now    = new \DateTimeImmutable('2026-12-22 10:00:00');

        $this->assertTrue($policy->isInWarningPeriod($this->createUser(PasswordRenewal::PLACE_RENEWAL_FORCED, $now->modify('+30 days')), $now));
        $this->assertFalse($policy->isInWarningPeriod($this->createUser(PasswordRenewal::PLACE_VALID, $now->modify('+1 day')), $now));
        $this->assertNull($policy->calculateWarnedUntil($now));
    }

    private function createUser(string $state, ?\DateTimeImmutable $expiresAt): User
    {
        $user = new User();
        $user->setPasswordRenewalState($state);
        $user->setPasswordExpiresAt($expiresAt);

        return $user;
    }
}
