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

namespace SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation;

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;

/**
 * Checks the values a decoded email confirmation token carries.
 *
 * @psalm-api
 */
class EmailConfirmationTokenValidator
{
    public function validate(EmailConfirmationToken $token): void
    {
        if ('' === trim($token->getUnique())) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation has no user.');
        }

        if (false === filter_var($token->getEmail(), FILTER_VALIDATE_EMAIL)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation does not carry a valid email.');
        }

        if ('' === $token->getSignature()) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not signed.');
        }
    }
}
