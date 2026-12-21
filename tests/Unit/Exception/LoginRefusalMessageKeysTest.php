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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailNotConfirmed;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordRenewalForced;
use SerendipityHQ\Bundle\UsersBundle\Exception\UserDeactivated;
use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class LoginRefusalMessageKeysTest extends TestCase
{
    /**
     * @return iterable<string, array{AccountStatusException, string}>
     */
    public static function refusalsProvider(): iterable
    {
        $user = new InMemoryUser('user@example.com', null);

        yield 'deactivated' => [new UserDeactivated($user), 'USER_DEACTIVATED'];
        yield 'email not confirmed' => [new EmailNotConfirmed($user), 'EMAIL_NOT_CONFIRMED'];
        yield 'password expired' => [new PasswordExpired($user), 'PASSWORD_EXPIRED'];
        yield 'password renewal forced' => [new PasswordRenewalForced($user), 'PASSWORD_RENEWAL_FORCED'];
    }

    #[DataProvider('refusalsProvider')]
    public function testEveryRefusalHasAKeyOfItsOwn(AccountStatusException $refusal, string $expectedKey): void
    {
        self::assertSame($expectedKey, $refusal->getMessageKey());
    }
}
