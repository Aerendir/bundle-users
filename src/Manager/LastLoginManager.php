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

namespace SerendipityHQ\Bundle\UsersBundle\Manager;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasLastLoginInterface;

/**
 * Records when a user logs in. It does not flush.
 *
 * The bundle calls it at every login that goes through a firewall. An app that lets a user in by other means, as a
 * registration that logs in the user it creates, calls it itself.
 *
 * @psalm-api
 */
final class LastLoginManager
{
    public function record(HasLastLoginInterface $user, ?\DateTimeImmutable $now = null): void
    {
        $user->setLastLoginAt($now ?? new \DateTimeImmutable());
    }
}
