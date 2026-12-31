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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Manager;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Manager\LastLoginManager;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;

final class LastLoginManagerTest extends TestCase
{
    public function testItRecordsWhenAUserLogsIn(): void
    {
        $user = new User();
        $this->assertNull($user->getLastLoginAt());

        $now = new \DateTimeImmutable('2026-12-31 18:00:00');
        (new LastLoginManager())->record($user, $now);

        $this->assertSame($now, $user->getLastLoginAt());
    }
}
