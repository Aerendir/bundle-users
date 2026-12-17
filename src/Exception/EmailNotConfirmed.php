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

use Symfony\Component\Security\Core\Exception\AccountStatusException;

/**
 * Thrown at login when the user has not confirmed its email yet.
 */
final class EmailNotConfirmed extends AccountStatusException
{
    public const MESSAGE_KEY = 'EMAIL_NOT_CONFIRMED';

    #[\Override]
    public function getMessageKey(): string
    {
        return self::MESSAGE_KEY;
    }
}
