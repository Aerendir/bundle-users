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

namespace SerendipityHQ\Bundle\UsersBundle\Event;

use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched when a token to reset the password was created: the app sends the link to the user.
 */
final class PasswordResetTokenCreatedEvent extends Event
{
    public function __construct(
        private readonly UserInterface $user,
        private readonly string $publicToken,
        private readonly \DateTimeInterface $expiresAt,
        private readonly int $lifetime,
        private readonly ?NotificationInterface $notification = null,
    ) {}

    public function getUser(): UserInterface
    {
        return $this->user;
    }

    /**
     * The token to put in the link.
     */
    public function getPublicToken(): string
    {
        return $this->publicToken;
    }

    public function getExpiresAt(): \DateTimeInterface
    {
        return $this->expiresAt;
    }

    /**
     * How long the token is valid, in seconds.
     */
    public function getLifetime(): int
    {
        return $this->lifetime;
    }

    /**
     * The notification recorded for this email, to pass to `PasswordResetEmailFactory`; null when the app records none.
     */
    public function getNotification(): ?NotificationInterface
    {
        return $this->notification;
    }
}
