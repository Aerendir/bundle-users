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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Manager;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Exception\CurrentPasswordInvalid;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class PasswordRenewalManagerTest extends KernelTestCase
{
    public function testChangingThePasswordRecordsWhen(): void
    {
        self::bootKernel();
        $user = UserFactory::createOne(['email' => 'test@example.com', 'plainPassword' => 'password123']);

        $this->assertNotNull($user->getPasswordChangedAt());
        $this->assertFalse($user->isPasswordRenewalRequired());
    }

    public function testFindsThePasswordsOlderThanTheMaxAge(): void
    {
        self::bootKernel();
        $old   = UserFactory::createOne(['email' => 'old@example.com', 'passwordChangedAt' => new \DateTimeImmutable('-91 days')]);
        $fresh = UserFactory::createOne(['email' => 'fresh@example.com', 'passwordChangedAt' => new \DateTimeImmutable('-1 day')]);

        $manager = $this->getManager();
        $found   = $manager->findOutdated();

        $this->assertCount(1, $found);
        $this->assertSame($old->getEmail(), $found[0] instanceof User ? $found[0]->getEmail() : null);
        $this->assertTrue($manager->isOutdated($old));
        $this->assertFalse($manager->isOutdated($fresh));
    }

    public function testExpiresWithAGracePeriod(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $now     = new \DateTimeImmutable('2026-12-17 10:00:00');

        $this->assertTrue($manager->canExpire($user));
        $manager->expire($user, '+7 days', $now);

        $this->assertSame(PasswordRenewal::PLACE_EXPIRED, $user->getPasswordRenewalState());
        $this->assertEquals(new \DateTimeImmutable('2026-12-24 10:00:00'), $user->getPasswordRenewalDeadline());
        $this->assertFalse($manager->canExpire($user));
    }

    public function testForcesTheRenewalWithoutGrace(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $now     = new \DateTimeImmutable('2026-12-17 10:00:00');

        $manager->expire($user, null, $now);
        $this->assertTrue($manager->canForceRenewal($user));
        $manager->forceRenewal($user, null, $now);

        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $user->getPasswordRenewalState());
        $this->assertEquals($now, $user->getPasswordRenewalDeadline());

        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->flush();
        $this->assertCount(0, $manager->findForceable());
    }

    public function testRenewsWithTheCurrentPassword(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com', 'plainPassword' => 'password123']);
        $manager->forceRenewal($user);

        $this->assertTrue($manager->canRenew($user));
        $manager->renew($user, 'password123', 'new-password-456');

        $this->assertSame(PasswordRenewal::PLACE_VALID, $user->getPasswordRenewalState());
        $this->assertNull($user->getPasswordRenewalDeadline());
        $this->assertSame('new-password-456', $user->getPlainPassword());
    }

    public function testANewPasswordFromAnyFlowMakesItValidAgain(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $manager->expire($user, '+7 days');

        $manager->markRenewed($user);

        $this->assertSame(PasswordRenewal::PLACE_VALID, $user->getPasswordRenewalState());
        $this->assertNull($user->getPasswordRenewalDeadline());

        $manager->markRenewed($user);
        $this->assertSame(PasswordRenewal::PLACE_VALID, $user->getPasswordRenewalState());
    }

    public function testRefusesAWrongCurrentPassword(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com', 'plainPassword' => 'password123']);
        $manager->forceRenewal($user);

        $this->expectException(CurrentPasswordInvalid::class);
        $manager->renew($user, 'wrong', 'new-password-456');
    }

    private function getManager(): PasswordRenewalManager
    {
        $manager = self::getContainer()->get(PasswordRenewalManager::class);
        $this->assertInstanceOf(PasswordRenewalManager::class, $manager);

        return $manager;
    }
}
