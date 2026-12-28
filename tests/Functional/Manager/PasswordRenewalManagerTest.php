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
    public function testRecordsNoWarningForAPasswordNoLongerAboutToExpire(): void
    {
        self::bootKernel();
        $manager = self::getContainer()->get(PasswordRenewalManager::class);
        $this->assertInstanceOf(PasswordRenewalManager::class, $manager);
        $now     = new \DateTimeImmutable();
        $soon    = UserFactory::createOne(['email' => 'soon@example.com', 'passwordExpiresAt' => $now->modify('+7 days')]);
        $renewed = UserFactory::createOne(['email' => 'renewed@example.com', 'passwordExpiresAt' => $now->modify('+90 days')]);

        $this->assertNotNull($manager->recordExpiryWarning($soon, $now));
        $this->assertNull($manager->recordExpiryWarning($renewed, $now));
    }

    public function testExpiresOnlyAPasswordStillValidWhoseExpiryCame(): void
    {
        self::bootKernel();
        $manager = self::getContainer()->get(PasswordRenewalManager::class);
        $this->assertInstanceOf(PasswordRenewalManager::class, $manager);
        $now      = new \DateTimeImmutable();
        $outdated = UserFactory::createOne(['email' => 'outdated@example.com', 'passwordExpiresAt' => $now]);
        $renewed  = UserFactory::createOne(['email' => 'renewed@example.com', 'passwordExpiresAt' => $now->modify('+1 second')]);
        $forced   = UserFactory::createOne(['email' => 'forced@example.com', 'passwordRenewalState' => PasswordRenewal::PLACE_RENEWAL_FORCED, 'passwordExpiresAt' => $now]);

        $this->assertTrue($manager->expireWhenOutdated($outdated, $now));
        $this->assertFalse($manager->expireWhenOutdated($renewed, $now));
        $this->assertFalse($manager->expireWhenOutdated($forced, $now));
        $this->assertSame(PasswordRenewal::PLACE_EXPIRED, $outdated->getPasswordRenewalState());
        $this->assertSame(PasswordRenewal::PLACE_VALID, $renewed->getPasswordRenewalState());
        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $forced->getPasswordRenewalState());
    }

    public function testChangingThePasswordRecordsWhenAndSetsTheExpiry(): void
    {
        self::bootKernel();
        $user = UserFactory::createOne(['email' => 'test@example.com', 'plainPassword' => 'password123']);

        $changedAt = $user->getPasswordChangedAt();
        $this->assertNotNull($changedAt);
        $this->assertEquals($changedAt->modify('+90 days'), $user->getPasswordExpiresAt());
        $this->assertFalse($user->isPasswordRenewalRequired());
    }

    public function testFindsTheValidPasswordsWhoseExpiryCame(): void
    {
        self::bootKernel();
        $old = UserFactory::createOne(['email' => 'old@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('-1 day')]);
        UserFactory::createOne(['email' => 'fresh@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('+1 day')]);
        UserFactory::createOne(['email' => 'never@example.com']);

        $found = $this->getManager()->findOutdated();

        $this->assertCount(1, $found);
        $this->assertSame($old->getEmail(), $found[0] instanceof User ? $found[0]->getEmail() : null);
    }

    public function testExpiringRecordsTheStateAndKeepsTheExpiry(): void
    {
        self::bootKernel();
        $manager   = $this->getManager();
        $expiresAt = new \DateTimeImmutable('-1 day');
        $user      = UserFactory::createOne(['email' => 'test@example.com', 'passwordExpiresAt' => $expiresAt]);

        $this->assertTrue($manager->canExpire($user));
        $expired = $manager->expireOutdated();

        $this->assertCount(1, $expired);
        $this->assertSame(PasswordRenewal::PLACE_EXPIRED, $user->getPasswordRenewalState());
        $this->assertEquals($expiresAt, $user->getPasswordExpiresAt());
        $this->assertFalse($manager->canExpire($user));
    }

    public function testForcesTheRenewalFromNowOrFromTheDateGiven(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $at      = new \DateTimeImmutable('2099-01-31 10:00:00');
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $later   = UserFactory::createOne(['email' => 'later@example.com']);

        $this->assertTrue($manager->canForceRenewal($user));
        $before = new \DateTimeImmutable();
        $manager->forceRenewal($user);
        $after = new \DateTimeImmutable();
        $manager->forceRenewal($later, $at);

        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $user->getPasswordRenewalState());
        $this->assertGreaterThanOrEqual($before, $user->getPasswordExpiresAt());
        $this->assertLessThanOrEqual($after, $user->getPasswordExpiresAt());
        $this->assertSame($at, $later->getPasswordExpiresAt());

        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->flush();
        $this->assertCount(0, $manager->findForceable());
    }

    public function testForcesTheRenewalOfEveryUserNotForcedYet(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        UserFactory::createOne(['email' => 'one@example.com']);
        UserFactory::createOne(['email' => 'two@example.com', 'passwordRenewalState' => PasswordRenewal::PLACE_RENEWAL_FORCED]);

        $forced = $manager->forceRenewalOfAll();

        $this->assertCount(1, $forced);
    }

    public function testRecomputesTheExpiryOfTheValidPasswordsFromTheMaxAge(): void
    {
        self::bootKernel();
        $manager   = $this->getManager();
        $changedAt = new \DateTimeImmutable('2026-12-01 10:00:00');
        $valid     = UserFactory::createOne(['email' => 'valid@example.com', 'passwordChangedAt' => $changedAt, 'passwordExpiresAt' => new \DateTimeImmutable('2026-12-08 10:00:00')]);
        $forcedAt  = new \DateTimeImmutable('2026-12-20 10:00:00');
        $forced    = UserFactory::createOne(['email' => 'forced@example.com', 'passwordChangedAt' => $changedAt, 'passwordRenewalState' => PasswordRenewal::PLACE_RENEWAL_FORCED, 'passwordExpiresAt' => $forcedAt]);
        $neverSet  = UserFactory::createOne(['email' => 'never@example.com']);

        $recomputed = $manager->recomputeExpiries();

        $this->assertCount(2, $recomputed);
        $this->assertEquals($changedAt->modify('+90 days'), $valid->getPasswordExpiresAt());
        $this->assertEquals($forcedAt, $forced->getPasswordExpiresAt());
        $this->assertNull($neverSet->getPasswordExpiresAt());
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
        $this->assertSame('new-password-456', $user->getPlainPassword());
    }

    public function testTheNewPasswordOfARenewalExpiresFromTheMaxAge(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com', 'plainPassword' => 'password123']);
        $manager->forceRenewal($user);
        $manager->renew($user, 'password123', 'new-password-456');

        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->flush();

        $changedAt = $user->getPasswordChangedAt();
        $this->assertNotNull($changedAt);
        $this->assertEquals($changedAt->modify('+90 days'), $user->getPasswordExpiresAt());
    }

    public function testANewPasswordFromAnyFlowMakesItValidAgain(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $manager->forceRenewal($user);

        $manager->markRenewed($user);
        $this->assertSame(PasswordRenewal::PLACE_VALID, $user->getPasswordRenewalState());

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
