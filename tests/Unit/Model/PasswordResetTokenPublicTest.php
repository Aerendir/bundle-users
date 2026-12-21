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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Model;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;

final class PasswordResetTokenPublicTest extends TestCase
{
    public function testHoldsTheSelectorAndTheVerifier(): void
    {
        $token = new PasswordResetTokenPublic(str_repeat('a', 20), str_repeat('b', 20));

        $this->assertSame(str_repeat('a', 20), $token->getSelector());
        $this->assertSame(str_repeat('b', 20), $token->getVerifier());
    }

    public function testRefusesASelectorOfTheWrongLength(): void
    {
        $this->expectException(PasswordResetTokenInvalid::class);
        new PasswordResetTokenPublic('short', str_repeat('b', 20));
    }

    public function testRefusesAVerifierOfTheWrongLength(): void
    {
        $this->expectException(PasswordResetTokenInvalid::class);
        new PasswordResetTokenPublic(str_repeat('a', 20), 'short');
    }
}
