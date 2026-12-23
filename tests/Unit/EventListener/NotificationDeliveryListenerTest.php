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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\EventListener\NotificationDeliveryListener;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\Notification;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Mailer\Envelope;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

final class NotificationDeliveryListenerTest extends TestCase
{
    public function testMarksSentTheNotificationTheEmailNames(): void
    {
        $notification = new Notification();
        $listener     = $this->createListener($notification, 1);

        $listener->onSent(new SentMessageEvent(new SentMessage($this->email('7'), new Envelope(new Address('from@example.com'), [new Address('to@example.com')]))));

        $this->assertNotNull($notification->getSentAt());
        $this->assertNull($notification->getFailedAt());
    }

    public function testMarksFailedTheNotificationTheEmailNames(): void
    {
        $notification = new Notification();
        $listener     = $this->createListener($notification, 1);

        $listener->onFailed(new FailedMessageEvent($this->email('7'), new \RuntimeException('down')));

        $this->assertNotNull($notification->getFailedAt());
        $this->assertNull($notification->getSentAt());
    }

    public function testLeavesAloneAnEmailThatNamesNoNotification(): void
    {
        $notification = new Notification();
        $listener     = $this->createListener($notification, 0);

        $listener->onSent(new SentMessageEvent(new SentMessage($this->email(null), new Envelope(new Address('from@example.com'), [new Address('to@example.com')]))));

        $this->assertNull($notification->getSentAt());
    }

    private function createListener(Notification $notification, int $flushes): NotificationDeliveryListener
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->method('find')->willReturnCallback(static fn (string $class, mixed $id): ?Notification => '7' === $id ? $notification : null);
        $entityManager->expects($this->exactly($flushes))->method('flush');

        return new NotificationDeliveryListener(new NotificationManager($entityManager, new EventDispatcher(), Notification::class), $entityManager);
    }

    private function email(?string $notificationId): Email
    {
        $email = (new Email())->from('from@example.com')->to('to@example.com')->subject('s')->text('t');

        if (null !== $notificationId) {
            $email->getHeaders()->addTextHeader(NotificationInterface::EMAIL_HEADER, $notificationId);
        }

        return $email;
    }
}
