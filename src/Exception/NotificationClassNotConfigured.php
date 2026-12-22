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

namespace SerendipityHQ\Bundle\UsersBundle\Exception;

/**
 * Thrown when the bundle has to record a notification, but `shq_users.notification_class` names no class.
 */
final class NotificationClassNotConfigured extends UsersException
{
    public function __construct()
    {
        parent::__construct('Recording a notification needs "shq_users.notification_class": the class of the app that implements NotificationInterface.');
    }
}
