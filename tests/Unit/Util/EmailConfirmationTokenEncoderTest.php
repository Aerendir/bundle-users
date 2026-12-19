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
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidator;

final class EmailConfirmationTokenEncoderTest extends TestCase
{
    public function testDecodesWhatItEncoded(): void
    {
        $expiresAt = new \DateTimeImmutable('2026-12-24 10:00:00');
        $token     = new EmailConfirmationToken('jane@example.com', 'test@example.com', $expiresAt, 'signature');
        $encoder   = $this->createEncoder();
        $string    = $encoder->encode($token);

        $decoded = $encoder->decode($string);

        $this->assertSame('jane@example.com', $decoded->getUnique());
        $this->assertSame('test@example.com', $decoded->getEmail());
        $this->assertSame($expiresAt->getTimestamp(), $decoded->getExpiresAt()->getTimestamp());
        $this->assertSame('signature', $decoded->getSignature());
        $this->assertFalse($decoded->isExpired(new \DateTimeImmutable('2026-12-24 09:59:59')));
        $this->assertTrue($decoded->isExpired(new \DateTimeImmutable('2026-12-24 10:00:00')));
        $this->assertSame($string, $encoder->encode($decoded));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideInvalidToken(): iterable
    {
        yield 'no dot' => ['abc'];
        yield 'not base64' => ['%%%.abc'];
        yield 'not the right data' => [self::encode('{"a":1}') . '.abc'];
        yield 'no email' => [self::encode('["jane",1]') . '.abc'];
        yield 'no user' => [self::encode('[" ","test@example.com",1]') . '.abc'];
        yield 'not an email' => [self::encode('["jane","not-an-email",1]') . '.abc'];
        yield 'not signed' => [self::encode('["jane","test@example.com",1]') . '.'];
    }

    /**
     * @dataProvider provideInvalidToken
     */
    #[DataProvider('provideInvalidToken')]
    public function testRefusesAnInvalidToken(string $token): void
    {
        $this->expectException(EmailConfirmationTokenInvalid::class);
        $this->createEncoder()->decode($token);
    }

    private function createEncoder(): TokenEncoder
    {
        $validator = new TokenValidator();

        return new TokenEncoder($validator);
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
