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
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenDecoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidator;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class EmailConfirmationTokenDecoderTest extends TestCase
{
    public function testReadsWhatTheTokenCarries(): void
    {
        $user = new User();
        $user->setEmail('jane@example.com');

        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $generator        = new TokenGenerator('secret', $propertyAccessor, 'email');
        $expiresAt        = new \DateTimeImmutable('2026-12-24 10:00:00');
        $string           = $generator->create($user, 'test@example.com', $expiresAt);

        $token = $this->createDecoder()->decode($string);

        $this->assertSame('jane@example.com', $token->getUnique());
        $this->assertSame('test@example.com', $token->getEmail());
        $this->assertSame($expiresAt->getTimestamp(), $token->getExpiresAt()->getTimestamp());
        $this->assertFalse($token->isExpired(new \DateTimeImmutable('2026-12-24 09:59:59')));
        $this->assertTrue($token->isExpired(new \DateTimeImmutable('2026-12-24 10:00:00')));
        $this->assertSame($string, $token->getPayload() . '.' . $token->getSignature());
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
        $this->createDecoder()->decode($token);
    }

    private function createDecoder(): TokenDecoder
    {
        return new TokenDecoder(new TokenValidator());
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
