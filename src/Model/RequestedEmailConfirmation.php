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
 * A confirmation of an email asked for and not told to the user yet: the app saves, then passes it to
 * `EmailConfirmationManager::dispatchRequestedConfirmation()`, which has the link sent.
 */
final class RequestedEmailConfirmation
{
    /**
     * @param string $token The token to put in the link
     * @param string $email The address to confirm, and to write to
     */
    public function __construct(
        #[\SensitiveParameter]
        public readonly string $token,
        public readonly string $email,
        public readonly ?NotificationInterface $notification,
    ) {}
}
