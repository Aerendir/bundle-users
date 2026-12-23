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
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;

final class PasswordResetPolicyTest extends TestCase
{
    public function testATokenExpiresOnceItsLifetimeIsOver(): void
    {
        $policy = new PasswordResetPolicy(600);

        $this->assertSame(600, $policy->getTokenLifetime());
        $this->assertEquals(new \DateTimeImmutable('2026-12-23 10:10:00'), $policy->calculateTokenExpiresAt(new \DateTimeImmutable('2026-12-23 10:00:00')));
    }

    public function testATokenLastsOneHourByDefault(): void
    {
        $this->assertSame(3600, (new PasswordResetPolicy())->getTokenLifetime());
    }

    public function testAUserCannotHaveMoreValidTokensThanTheMaximum(): void
    {
        $policy = new PasswordResetPolicy(maxActiveTokens: 3);

        $this->assertFalse($policy->hasTooManyActiveTokens(2));
        $this->assertTrue($policy->hasTooManyActiveTokens(3));
    }

    public function testARequestWaitsTheMinimumTimeAfterTheLastOne(): void
    {
        $policy = new PasswordResetPolicy(minTimeBetweenTokens: 180);
        $last   = new \DateTimeImmutable('2026-12-23 10:00:00');

        $this->assertTrue($policy->isRequestTooSoon($last, $last->modify('+179 seconds')));
        $this->assertFalse($policy->isRequestTooSoon($last, $last->modify('+180 seconds')));
    }

    public function testAnExpiredTokenIsKeptForItsLifespan(): void
    {
        $policy = new PasswordResetPolicy(expiredTokensLifespan: '3 week');

        $this->assertEquals(new \DateTimeImmutable('2026-12-02 10:00:00'), $policy->calculateExpiredTokensKeptSince(new \DateTimeImmutable('2026-12-23 10:00:00')));
    }
}
