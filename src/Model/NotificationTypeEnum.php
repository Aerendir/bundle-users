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

/**
 * What a notification of the bundle tells its user.
 */
enum NotificationTypeEnum: string
{
    /**
     * The link that confirms an email of the user.
     */
    case EmailConfirmation = 'email_confirmation';

    /**
     * The warning that the password of the user is about to expire.
     */
    case PasswordExpiryWarning = 'password_expiry_warning';

    /**
     * The request to renew the password, expired or forced.
     */
    case PasswordRenewal = 'password_renewal';

    /**
     * The link to reset the password, asked for by the user.
     */
    case PasswordReset = 'password_reset';
}
