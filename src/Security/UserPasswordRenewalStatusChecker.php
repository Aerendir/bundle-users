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

namespace SerendipityHQ\Bundle\UsersBundle\Security;

use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalPendingEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordRenewalForced;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Security\MagicLink\MagicLinkLogin;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordExpiryPolicy;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Refuses the login of a user whose password expired, from the date it expires on; before that date, within the warning
 * period or whenever the renewal was forced, it lets the user in and dispatches `PasswordRenewalPendingEvent`, so the
 * app can tell the user.
 *
 * The bundle does not register it on any firewall: the app chooses to, with the firewall's `user_checker` option or,
 * when it has more checkers, with the tag `security.user_checker.<firewall>`.
 *
 * A user who logs in with a magic link may not use a password at all: with `shq_users.password.force_renewal_on_magic_link_login`
 * set to false, it lets that user in.
 */
final class UserPasswordRenewalStatusChecker implements UserCheckerInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
        private readonly MagicLinkLogin $magicLinkLogin,
        private readonly bool $forceRenewalOnMagicLinkLogin = true,
        private readonly PasswordExpiryPolicy $expiryPolicy = new PasswordExpiryPolicy(),
    ) {}

    #[\Override]
    public function checkPreAuth(UserInterface $user): void
    {
    }

    #[\Override]
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ( ! $user instanceof HasPasswordRenewalInterface) {
            return;
        }

        $now = new \DateTimeImmutable();

        if ($this->expiryPolicy->isInWarningPeriod($user, $now)) {
            $this->dispatcher->dispatch(new PasswordRenewalPendingEvent($user));

            return;
        }

        if (false === $this->expiryPolicy->isExpired($user, $now)) {
            return;
        }

        if (false === $this->forceRenewalOnMagicLinkLogin && $this->magicLinkLogin->isMagicLinkLogin()) {
            return;
        }

        if (PasswordRenewal::PLACE_RENEWAL_FORCED === $user->getPasswordRenewalState()) {
            throw new PasswordRenewalForced($user);
        }

        throw new PasswordExpired($user);
    }
}
