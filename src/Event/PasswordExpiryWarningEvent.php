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
 * Dispatched by `shq:user:password:warn` for each user whose password is about to expire and who was not warned of that
 * expiry yet: the app sends the email, through its mailer and its queues. The notification is already recorded.
 */
final class PasswordExpiryWarningEvent extends UserAbstractEvent
{
    public function __construct(
        private readonly HasPasswordRenewalInterface&UserInterface $userWithPasswordRenewal,
        private readonly NotificationInterface $notification,
        private readonly string $locale,
        private readonly ?string $renewalUrl,
    ) {
        parent::__construct($userWithPasswordRenewal);
    }

    public function getUserWithPasswordRenewal(): HasPasswordRenewalInterface&UserInterface
    {
        return $this->userWithPasswordRenewal;
    }

    /**
     * The notification recorded for this warning: `PasswordExpiryWarningEmailFactory` names it in the email, so that it
     * is marked sent or failed once the mailer is done.
     */
    public function getNotification(): NotificationInterface
    {
        return $this->notification;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getRenewalUrl(): ?string
    {
        return $this->renewalUrl;
    }
}
