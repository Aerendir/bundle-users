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

namespace SerendipityHQ\Bundle\UsersBundle\Model;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

/**
 * Implements NotificationInterface but for the identifier and the user, which are the app's: their type and their
 * mapping depend on its entities.
 */
trait NotificationTrait
{
    #[ORM\Column(type: Types::STRING, length: 100, enumType: NotificationTypeEnum::class)]
    private NotificationTypeEnum $type;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: NotificationChannelEnum::class)]
    private NotificationChannelEnum $channel = NotificationChannelEnum::Email;

    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $reference = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $queuedAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $sentAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $failedAt = null;

    public function getType(): NotificationTypeEnum
    {
        return $this->type;
    }

    public function setType(NotificationTypeEnum $type): void
    {
        $this->type = $type;
    }

    public function getChannel(): NotificationChannelEnum
    {
        return $this->channel;
    }

    public function setChannel(NotificationChannelEnum $channel): void
    {
        $this->channel = $channel;
    }

    public function getReference(): ?string
    {
        return $this->reference;
    }

    public function setReference(?string $reference): void
    {
        $this->reference = $reference;
    }

    public function getQueuedAt(): \DateTimeImmutable
    {
        return $this->queuedAt;
    }

    public function setQueuedAt(\DateTimeImmutable $queuedAt): void
    {
        $this->queuedAt = $queuedAt;
    }

    public function getSentAt(): ?\DateTimeImmutable
    {
        return $this->sentAt;
    }

    public function setSentAt(?\DateTimeImmutable $sentAt): void
    {
        $this->sentAt = $sentAt;
    }

    public function getFailedAt(): ?\DateTimeImmutable
    {
        return $this->failedAt;
    }

    public function setFailedAt(?\DateTimeImmutable $failedAt): void
    {
        $this->failedAt = $failedAt;
    }
}
