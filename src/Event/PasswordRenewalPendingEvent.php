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
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched at login when the password of the user is about to expire: within the warning period, or before the date a
 * forced renewal set. The app tells the user, for example with a field in its token.
 */
final class PasswordRenewalPendingEvent extends UserAbstractEvent
{
    public function __construct(
        private readonly HasPasswordRenewalInterface&UserInterface $userWithPasswordRenewal,
    ) {
        parent::__construct($userWithPasswordRenewal);
    }

    /**
     * Why the password is to renew: `PasswordRenewal::PLACE_RENEWAL_FORCED` when the renewal was forced,
     * `PasswordRenewal::PLACE_EXPIRED` when the password is getting too old.
     */
    public function getReason(): string
    {
        return PasswordRenewal::PLACE_RENEWAL_FORCED === $this->userWithPasswordRenewal->getPasswordRenewalState()
            ? PasswordRenewal::PLACE_RENEWAL_FORCED
            : PasswordRenewal::PLACE_EXPIRED;
    }

    /**
     * When the password expires, from which on the login is refused.
     */
    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->userWithPasswordRenewal->getPasswordExpiresAt();
    }
}
