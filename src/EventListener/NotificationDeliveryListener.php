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

namespace SerendipityHQ\Bundle\UsersBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mime\Message;
use Symfony\Component\Mime\RawMessage;

/**
 * Marks a notification sent, or failed, when the mailer is done with the email that names it: in the request that sent
 * it, or in the worker of the queue the app routes its emails through. It only maps the event: the work is the
 * manager's.
 *
 * @psalm-api
 */
final class NotificationDeliveryListener
{
    public function __construct(
        private readonly NotificationManager $notificationManager,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function onSent(SentMessageEvent $event): void
    {
        $id = $this->notificationOf($event->getMessage()->getOriginalMessage());

        if (null !== $id) {
            $this->notificationManager->markSent($id);
            $this->entityManager->flush();
        }
    }

    public function onFailed(FailedMessageEvent $event): void
    {
        $id = $this->notificationOf($event->getMessage());

        if (null !== $id) {
            $this->notificationManager->markFailed($id);
            $this->entityManager->flush();
        }
    }

    private function notificationOf(RawMessage $message): ?string
    {
        if ( ! $message instanceof Message) {
            return null;
        }

        return $message->getHeaders()->get(NotificationInterface::EMAIL_HEADER)?->getBodyAsString();
    }
}
