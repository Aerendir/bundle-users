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

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A reset of the password asked for and not told to the user yet: the app saves, then passes it to
 * `PasswordManager::dispatchRequestedReset()`, which has the link sent.
 *
 * It holds the token in clear, which is stored nowhere: never save it nor log it.
 */
final class RequestedPasswordReset
{
    public function __construct(
        public readonly UserInterface $user,
        #[\SensitiveParameter]
        public readonly string $publicToken,
        public readonly \DateTimeInterface $expiresAt,
        public readonly int $lifetime,
        public readonly ?NotificationInterface $notification,
    ) {}
}
