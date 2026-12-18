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
 * Passwords were asked to expire, but `shq_users.password.max_age` is not configured.
 */
final class PasswordMaxAgeNotConfigured extends PasswordException
{
    public function __construct()
    {
        parent::__construct('Configure "shq_users.password.max_age" to let passwords expire.');
    }
}
