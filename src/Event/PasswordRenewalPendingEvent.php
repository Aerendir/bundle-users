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

namespace SerendipityHQ\Bundle\UsersBundle\Event;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched at login when the password of the user is to renew but its grace period is not over yet: the app tells
 * the user, for example with a field in its token.
 */
final class PasswordRenewalPendingEvent extends UserAbstractEvent
{
    public function __construct(
        private readonly HasPasswordRenewalInterface&UserInterface $userWithPasswordRenewal,
    ) {
        parent::__construct($userWithPasswordRenewal);
    }

    /**
     * Why the password is to renew: `PasswordRenewal::PLACE_EXPIRED` or `PasswordRenewal::PLACE_RENEWAL_FORCED`.
     */
    public function getReason(): string
    {
        return $this->userWithPasswordRenewal->getPasswordRenewalState();
    }

    public function getDeadline(): ?\DateTimeImmutable
    {
        return $this->userWithPasswordRenewal->getPasswordRenewalDeadline();
    }
}
