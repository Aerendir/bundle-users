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
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched when the confirmation of an email was asked for, and saved: the app sends the link to the user.
 */
final class EmailConfirmationRequestedEvent extends Event
{
    public function __construct(
        #[\SensitiveParameter]
        private readonly string $token,
        private readonly string $email,
        private readonly ?NotificationInterface $notification = null,
    ) {}

    /**
     * The token to put in the link.
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /**
     * The address to confirm, and to write to.
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    /**
     * The notification recorded for this email, to pass to `EmailConfirmationEmailFactory`; null when the app records none.
     */
    public function getNotification(): ?NotificationInterface
    {
        return $this->notification;
    }
}
