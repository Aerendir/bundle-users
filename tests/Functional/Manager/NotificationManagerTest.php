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
use SerendipityHQ\Bundle\UsersBundle\Event\NotificationCreatedEvent;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\Notification;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class NotificationManagerTest extends KernelTestCase
{
    public function testRecordsANotificationAndLetsTheAppFillItsOwnData(): void
    {
        self::bootKernel();
        $this->dispatcher()->addListener(NotificationCreatedEvent::class, static function (NotificationCreatedEvent $event): void {
            $notification = $event->getNotification();
            if ($notification instanceof Notification) {
                $notification->setCampaign('winter');
            }
        });
        $user = UserFactory::createOne(['email' => 'test@example.com']);
        $now  = new \DateTimeImmutable('2026-12-22 10:00:00');

        $notification = $this->manager()->record($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, NotificationInterface::CHANNEL_EMAIL, '2027-01-05', $now);
        $this->entityManager()->flush();

        $this->assertInstanceOf(Notification::class, $notification);
        $this->assertNotNull($notification->getId());
        $this->assertSame($user, $notification->getUser());
        $this->assertSame(NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, $notification->getType());
        $this->assertSame(NotificationInterface::CHANNEL_EMAIL, $notification->getChannel());
        $this->assertSame('2027-01-05', $notification->getReference());
        $this->assertEquals($now, $notification->getQueuedAt());
        $this->assertNull($notification->getSentAt());
        $this->assertSame('winter', $notification->getCampaign());
    }

    public function testTellsWhetherANotificationAboutAReferenceWasRecorded(): void
    {
        self::bootKernel();
        $manager = $this->manager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $other   = UserFactory::createOne(['email' => 'other@example.com']);
        $manager->record($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, NotificationInterface::CHANNEL_EMAIL, '2027-01-05');
        $this->entityManager()->flush();

        $this->assertTrue($manager->wasRecorded($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, '2027-01-05'));
        $this->assertFalse($manager->wasRecorded($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, '2027-04-05'));
        $this->assertFalse($manager->wasRecorded($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, null));
        $this->assertFalse($manager->wasRecorded($other, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, '2027-01-05'));
    }

    public function testMarksANotificationSentOrFailed(): void
    {
        self::bootKernel();
        $manager = $this->manager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $sent    = $manager->record($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, NotificationInterface::CHANNEL_EMAIL, 'a');
        $failed  = $manager->record($user, NotificationInterface::TYPE_PASSWORD_EXPIRY_WARNING, NotificationInterface::CHANNEL_EMAIL, 'b');
        $this->entityManager()->flush();
        $now = new \DateTimeImmutable('2026-12-22 10:05:00');

        $sentId   = $sent->getId();
        $failedId = $failed->getId();
        $this->assertNotNull($sentId);
        $this->assertNotNull($failedId);
        $manager->markSent($sentId, $now);
        $manager->markFailed($failedId, $now);

        $this->assertEquals($now, $sent->getSentAt());
        $this->assertNull($sent->getFailedAt());
        $this->assertEquals($now, $failed->getFailedAt());
        $this->assertNull($failed->getSentAt());
    }

    private function manager(): NotificationManager
    {
        $manager = self::getContainer()->get(NotificationManager::class);
        $this->assertInstanceOf(NotificationManager::class, $manager);

        return $manager;
    }

    private function dispatcher(): EventDispatcherInterface
    {
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);

        return $dispatcher;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
