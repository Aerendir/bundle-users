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

use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched for each user a password command asked to renew its password, when the command was told to notify them:
 * the app sends the email, to the address it chooses, for example built with `PasswordRenewalEmailFactory`.
 */
final class PasswordRenewalRequestedEvent extends UserAbstractEvent
{
    public function __construct(
        private readonly HasPasswordRenewalInterface&UserInterface $userWithPasswordRenewal,
        private readonly string $locale,
        private readonly ?string $renewalUrl,
        private readonly ?NotificationInterface $notification = null,
    ) {
        parent::__construct($userWithPasswordRenewal);
    }

    public function getUserWithPasswordRenewal(): HasPasswordRenewalInterface&UserInterface
    {
        return $this->userWithPasswordRenewal;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getRenewalUrl(): ?string
    {
        return $this->renewalUrl;
    }

    /**
     * The notification recorded for this email, to pass to `PasswordRenewalEmailFactory`; null when the app records none.
     */
    public function getNotification(): ?NotificationInterface
    {
        return $this->notification;
    }
}
