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
 * The token is malformed, was not signed by this app, belongs to another user, or its user already confirmed the email.
 */
final class EmailConfirmationTokenInvalid extends EmailConfirmationException
{
    public function __construct(string $message = 'The token of the email confirmation is not valid.', ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
