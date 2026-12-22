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

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * One batch of the warnings of an expiry: the users to warn with their notification, and how many users the batch read,
 * which says whether another batch follows.
 *
 * @psalm-api
 */
final class PasswordExpiryWarnings
{
    /**
     * @param list<array{user: HasPasswordRenewalInterface&UserInterface, notification: NotificationInterface}> $warnings
     */
    public function __construct(
        public readonly array $warnings,
        public readonly int $read,
    ) {}
}
