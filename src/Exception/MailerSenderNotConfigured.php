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
 * The bundle was asked to send an email, but `shq_users.mailer.from` is not configured.
 */
final class MailerSenderNotConfigured extends UsersException
{
    public function __construct()
    {
        parent::__construct('Configure "shq_users.mailer.from" to let the bundle send its emails.');
    }
}
