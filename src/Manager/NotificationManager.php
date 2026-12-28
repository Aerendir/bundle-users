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

namespace SerendipityHQ\Bundle\UsersBundle\Manager;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Event\NotificationCreatedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\NotificationClassNotConfigured;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationChannelEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Records the notifications sent to the users, and tells whether one was already sent. It does not flush.
 *
 * @psalm-api
 */
final class NotificationManager
{
    /**
     * @param class-string<NotificationInterface>|null $notificationClass
     */
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $dispatcher,
        private readonly ?string $notificationClass,
    ) {}

    /**
     * Records that the bundle asks the app to send a notification now.
     */
    public function record(UserInterface $user, NotificationTypeEnum $type, NotificationChannelEnum $channel, ?string $reference = null, ?\DateTimeImmutable $now = null): NotificationInterface
    {
        $notificationClass = $this->notificationClass();
        $notification      = new $notificationClass();
        $notification->setUser($user);
        $notification->setType($type);
        $notification->setChannel($channel);
        $notification->setReference($reference);
        $notification->setQueuedAt($now ?? new \DateTimeImmutable());

        $this->dispatcher->dispatch(new NotificationCreatedEvent($notification));
        $this->entityManager->persist($notification);

        return $notification;
    }

    /**
     * Records a notification the bundle sends whether or not the app keeps a log of them: null when it does not.
     */
    public function recordWhenConfigured(UserInterface $user, NotificationTypeEnum $type, NotificationChannelEnum $channel, ?string $reference = null, ?\DateTimeImmutable $now = null): ?NotificationInterface
    {
        return null === $this->notificationClass ? null : $this->record($user, $type, $channel, $reference, $now);
    }

    /**
     * Whether a notification of `$type` about `$reference` was already recorded for the user.
     */
    public function wasRecorded(UserInterface $user, NotificationTypeEnum $type, ?string $reference): bool
    {
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('COUNT(n)')
            ->from($this->notificationClass(), 'n')
            ->where('n.user = :user')
            ->andWhere('n.type = :type')
            ->setParameter('user', $user)
            ->setParameter('type', $type);

        if (null === $reference) {
            $queryBuilder->andWhere('n.reference IS NULL');
        } else {
            $queryBuilder->andWhere('n.reference = :reference')->setParameter('reference', $reference);
        }

        $count = $queryBuilder->getQuery()->getSingleScalarResult();

        return 0 < (int) $count;
    }

    public function markSent(int|string $id, ?\DateTimeImmutable $now = null): void
    {
        $this->find($id)?->setSentAt($now ?? new \DateTimeImmutable());
    }

    public function markFailed(int|string $id, ?\DateTimeImmutable $now = null): void
    {
        $this->find($id)?->setFailedAt($now ?? new \DateTimeImmutable());
    }

    private function find(int|string $id): ?NotificationInterface
    {
        return $this->entityManager->find($this->notificationClass(), $id);
    }

    /**
     * @return class-string<NotificationInterface>
     */
    private function notificationClass(): string
    {
        if (null === $this->notificationClass) {
            throw new NotificationClassNotConfigured();
        }

        return $this->notificationClass;
    }
}
