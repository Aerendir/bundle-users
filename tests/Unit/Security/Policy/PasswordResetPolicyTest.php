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
}
