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
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\EmailConfirmationTokenDecoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\EmailConfirmationTokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\EmailConfirmationTokenValidator;

final class EmailConfirmationTokenGeneratorTest extends TestCase
{
    public function testASignedTokenVerifies(): void
    {
        $generator = new EmailConfirmationTokenGenerator('secret');
        $token     = $generator->create('jane', 'test@example.com', 'unconfirmed', new \DateTimeImmutable('+1 day'));

        $this->expectNotToPerformAssertions();
        $generator->verify($this->decode($token), 'unconfirmed');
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
        $token = (new EmailConfirmationTokenGenerator('secret'))->create('jane', 'test@example.com', 'unconfirmed', new \DateTimeImmutable('+1 day'));

        $this->expectException(EmailConfirmationTokenInvalid::class);
        (new EmailConfirmationTokenGenerator($secret))->verify($this->decode($token), $state);
    }

    private function decode(string $token): EmailConfirmationToken
    {
        return (new EmailConfirmationTokenDecoder(new EmailConfirmationTokenValidator()))->decode($token);
    }
}
