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

/**
 * Dispatched when the bundle created a notification, before it is saved: the app fills the data of its own.
 */
final class NotificationCreatedEvent
{
    public function __construct(
        private readonly NotificationInterface $notification,
    ) {}

    public function getNotification(): NotificationInterface
    {
        return $this->notification;
    }
}
