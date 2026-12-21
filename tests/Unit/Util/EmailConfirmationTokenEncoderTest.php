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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenEncoder;

final class EmailConfirmationTokenEncoderTest extends TestCase
{
    public function testDecodesWhatItEncoded(): void
    {
        $expiresAt = new \DateTimeImmutable('2026-12-24 10:00:00');
        $token     = new EmailConfirmationToken('jane@example.com', 'test@example.com', $expiresAt, 'signature');
        $encoder   = new TokenEncoder(EmailConfirmationToken::class);
        $string    = $encoder->encode($token);

        $decoded = $encoder->decode($string);

        $this->assertSame('jane@example.com', $decoded->getUnique());
        $this->assertSame('test@example.com', $decoded->getConfirmingEmail());
        $this->assertSame($expiresAt->getTimestamp(), $decoded->getExpiresAt()->getTimestamp());
        $this->assertSame('signature', $decoded->getSignature());
        $this->assertSame($string, $encoder->encode($decoded));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideInvalidToken(): iterable
    {
        $signature = self::encode('signature');

        yield 'no dot' => ['abc'];
        yield 'not base64' => ['%%%.' . $signature];
        yield 'not the right data' => [self::encode('{"a":1}') . '.' . $signature];
        yield 'no email' => [self::encode('{"unique":"jane","expiresAt":1}') . '.' . $signature];
        yield 'no user' => [self::encode('{"unique":" ","email":"test@example.com","expiresAt":1}') . '.' . $signature];
        yield 'not an email' => [self::encode('{"unique":"jane","email":"not-an-email","expiresAt":1}') . '.' . $signature];
        yield 'not signed' => [self::encode('{"unique":"jane","email":"test@example.com","expiresAt":1}') . '.'];
    }

    /**
     * @dataProvider provideInvalidToken
     */
    #[DataProvider('provideInvalidToken')]
    public function testRefusesAnInvalidToken(string $token): void
    {
        $encoder = new TokenEncoder(EmailConfirmationToken::class);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $encoder->decode($token);
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
