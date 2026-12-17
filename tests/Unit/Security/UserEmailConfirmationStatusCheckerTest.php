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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailNotConfirmed;
use SerendipityHQ\Bundle\UsersBundle\Security\UserEmailConfirmationStatusChecker;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserEmailConfirmationStatusCheckerTest extends TestCase
{
    public function testAConfirmedUserPasses(): void
    {
        $user = new User();
        $user->setEmailConfirmationState(EmailConfirmation::PLACE_CONFIRMED);

        (new UserEmailConfirmationStatusChecker())->checkPreAuth($user);

        $this->assertTrue($user->isEmailConfirmed());
    }

    public function testAnUnconfirmedUserIsRefused(): void
    {
        $user = new User();

        try {
            (new UserEmailConfirmationStatusChecker())->checkPreAuth($user);
            $this->fail('A user with an unconfirmed email must be refused.');
        } catch (EmailNotConfirmed $emailNotConfirmed) {
            $this->assertSame($user, $emailNotConfirmed->getUser());
            $this->assertSame(EmailNotConfirmed::MESSAGE_KEY, $emailNotConfirmed->getMessageKey());
        }
    }

    public function testAUserWithoutEmailConfirmationPasses(): void
    {
        $user = new InMemoryUser('test', null);

        (new UserEmailConfirmationStatusChecker())->checkPreAuth($user);
        (new UserEmailConfirmationStatusChecker())->checkPostAuth($user);

        $this->assertSame('test', $user->getUserIdentifier());
    }
}
