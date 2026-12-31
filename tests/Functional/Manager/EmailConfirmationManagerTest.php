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

use SerendipityHQ\Bundle\UsersBundle\Event\EmailConfirmationRequestedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Manager\EmailConfirmationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class EmailConfirmationManagerTest extends KernelTestCase
{
    public function testANewUserHasItsEmailUnconfirmed(): void
    {
        self::bootKernel();
        $user = UserFactory::createOne(['email' => 'test@example.com']);

        $this->assertFalse($user->isEmailConfirmed());
    }

    public function testTheTokenConfirmsTheEmailOfItsUser(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $confirmed = $manager->confirmWithToken($manager->createToken($user, 'test@example.com'));

        $this->assertSame($user, $confirmed);
        $this->assertTrue($user->isEmailConfirmed());
        $this->assertFalse($manager->canConfirm($user));
    }

    public function testATokenWorksOnlyOnce(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $token   = $manager->createToken($user, 'test@example.com');
        $manager->confirmWithToken($token);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $manager->confirmWithToken($token);
    }

    public function testTheTokenSaysWhichEmailItConfirms(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $this->assertSame('other@example.com', $manager->readToken($manager->createToken($user, 'other@example.com'))->getConfirmingEmail());
    }

    public function testAnExpiredTokenIsRefused(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $token   = $manager->createToken($user, 'test@example.com', new \DateTimeImmutable('-2 days'));

        $this->expectException(EmailConfirmationTokenExpired::class);
        $manager->confirmWithToken($token);
    }

    public function testAskingForTheConfirmationRecordsItsEmail(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $now     = new \DateTimeImmutable();

        $confirmation = $manager->requestConfirmation($user, 'other@example.com', $now);

        $this->assertSame('other@example.com', $confirmation->email);
        $this->assertSame('other@example.com', $manager->readToken($confirmation->token)->getConfirmingEmail());
        $this->assertSame($user, $manager->confirmWithToken($confirmation->token));

        $notification = $confirmation->notification;
        $this->assertInstanceOf(NotificationInterface::class, $notification);
        $this->assertNull($notification->getId(), 'The app saves it.');
        $this->assertSame($user, $notification->getUser());
        $this->assertSame(NotificationTypeEnum::EmailConfirmation, $notification->getType());
        $this->assertSame('other@example.com', $notification->getReference());
        $this->assertSame($now, $notification->getQueuedAt());
    }

    public function testTheAppIsToldToSendTheLinkOnlyWhenItAsks(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        /** @var \ArrayObject<int, EmailConfirmationRequestedEvent> $events */
        $events          = new \ArrayObject();
        $eventDispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $eventDispatcher);
        $eventDispatcher->addListener(EmailConfirmationRequestedEvent::class, static function (EmailConfirmationRequestedEvent $event) use ($events): void {
            $events->append($event);
        });

        $confirmation = $manager->requestConfirmation($user, 'other@example.com');
        $this->assertCount(0, $events, 'The app has not saved yet.');

        $manager->dispatchRequestedConfirmation($confirmation);

        $this->assertCount(1, $events);
        $event = $events[0];
        $this->assertInstanceOf(EmailConfirmationRequestedEvent::class, $event);
        $this->assertSame($confirmation->token, $event->getToken());
        $this->assertSame('other@example.com', $event->getEmail());
        $this->assertInstanceOf(NotificationInterface::class, $event->getNotification());
        $this->assertSame($confirmation->notification, $event->getNotification());
    }

    public function testTheEmailIsConfirmedWithoutAToken(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $manager->confirm($user);

        $this->assertTrue($user->isEmailConfirmed());
    }

    private function getManager(): EmailConfirmationManager
    {
        $manager = self::getContainer()->get(EmailConfirmationManager::class);
        $this->assertInstanceOf(EmailConfirmationManager::class, $manager);

        return $manager;
    }
}
