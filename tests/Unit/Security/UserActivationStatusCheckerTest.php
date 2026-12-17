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
use SerendipityHQ\Bundle\UsersBundle\Exception\UserDeactivated;
use SerendipityHQ\Bundle\UsersBundle\Security\UserActivationStatusChecker;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserActivationStatusCheckerTest extends TestCase
{
    public function testAnActiveUserPasses(): void
    {
        $user = new User();

        (new UserActivationStatusChecker())->checkPreAuth($user);

        $this->assertTrue($user->isActive());
    }

    public function testADeactivatedUserIsRefused(): void
    {
        $user = new User();
        $user->setActivationState(Activation::PLACE_DEACTIVATED);

        try {
            (new UserActivationStatusChecker())->checkPreAuth($user);
            $this->fail('A deactivated user must be refused.');
        } catch (UserDeactivated $userDeactivated) {
            $this->assertSame($user, $userDeactivated->getUser());
            $this->assertSame(UserDeactivated::MESSAGE_KEY, $userDeactivated->getMessageKey());
        }
    }

    /**
     * A user without activation is not the checker's business.
     */
    public function testAUserWithoutActivationPasses(): void
    {
        $user = new InMemoryUser('test', null);

        (new UserActivationStatusChecker())->checkPreAuth($user);
        (new UserActivationStatusChecker())->checkPostAuth($user);

        $this->assertSame('test', $user->getUserIdentifier());
    }
}
