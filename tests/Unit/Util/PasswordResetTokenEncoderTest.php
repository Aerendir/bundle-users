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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Util;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenEncoder;

final class PasswordResetTokenEncoderTest extends TestCase
{
    public function testDecodesWhatItEncoded(): void
    {
        $encoder = new TokenEncoder();
        $token   = new PasswordResetTokenPublic(str_repeat('a', 20), str_repeat('b', 20));
        $string  = $encoder->encode($token);
        $decoded = $encoder->decode($string);

        $this->assertSame(str_repeat('a', 20) . str_repeat('b', 20), $string);
        $this->assertSame($token->getSelector(), $decoded->getSelector());
        $this->assertSame($token->getVerifier(), $decoded->getVerifier());
    }

    public function testRefusesAStringOfTheWrongLength(): void
    {
        $encoder = new TokenEncoder();

        $this->expectException(PasswordResetTokenInvalid::class);
        $encoder->decode('short');
    }
}
