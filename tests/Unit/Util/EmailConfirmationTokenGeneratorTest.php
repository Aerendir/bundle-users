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
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmationTokenGenerator;

final class EmailConfirmationTokenGeneratorTest extends TestCase
{
    public function testAValidTokenGivesItsUnique(): void
    {
        $generator = new EmailConfirmationTokenGenerator('secret');
        $now       = new \DateTimeImmutable('2026-12-17 10:00:00');
        $token     = $generator->create('test@example.com', 'test@example.com', 'unconfirmed', $now->modify('+1 day'));

        $this->assertSame('test@example.com', $generator->readUnique($token, $now));
        $this->assertSame('test@example.com', $generator->readEmail($token));
        $generator->verify($token, 'unconfirmed');
    }

    public function testAnExpiredTokenIsRefused(): void
    {
        $generator = new EmailConfirmationTokenGenerator('secret');
        $now       = new \DateTimeImmutable('2026-12-17 10:00:00');
        $token     = $generator->create('test@example.com', 'test@example.com', 'unconfirmed', $now);

        $this->expectException(EmailConfirmationTokenExpired::class);
        $generator->readUnique($token, $now);
    }

    /**
     * @return iterable<string, array{0: string, 1: string}>
     */
    public static function provideChangedUser(): iterable
    {
        yield 'another secret' => ['other', 'unconfirmed'];
        yield 'already confirmed' => ['secret', 'confirmed'];
    }

    /**
     * @dataProvider provideChangedUser
     */
    #[DataProvider('provideChangedUser')]
    public function testASignatureThatDoesNotMatchIsRefused(string $secret, string $state): void
    {
        $token = (new EmailConfirmationTokenGenerator('secret'))->create('test@example.com', 'test@example.com', 'unconfirmed', new \DateTimeImmutable('+1 day'));

        $this->expectException(EmailConfirmationTokenInvalid::class);
        (new EmailConfirmationTokenGenerator($secret))->verify($token, $state);
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideMalformedToken(): iterable
    {
        yield 'no dot' => ['abc'];
        yield 'not base64' => ['%%%.abc'];
        yield 'not the right data' => [rtrim(strtr(base64_encode('{"a":1}'), '+/', '-_'), '=') . '.abc'];
        yield 'no email' => [rtrim(strtr(base64_encode('["test@example.com",1]'), '+/', '-_'), '=') . '.abc'];
    }

    /**
     * @dataProvider provideMalformedToken
     */
    #[DataProvider('provideMalformedToken')]
    public function testAMalformedTokenIsRefused(string $token): void
    {
        $this->expectException(EmailConfirmationTokenInvalid::class);
        (new EmailConfirmationTokenGenerator('secret'))->readUnique($token, new \DateTimeImmutable());
    }
}
