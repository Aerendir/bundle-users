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
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Refuses the login of a user whose password is to renew once its grace period is over; during the grace period it
 * lets the user in and dispatches `PasswordRenewalPendingEvent`, so the app can tell the user.
 *
 * The bundle does not register it on any firewall: the app chooses to, with the firewall's `user_checker` option or,
 * when it has more checkers, with the tag `security.user_checker.<firewall>`.
 */
final class UserPasswordRenewalStatusChecker implements UserCheckerInterface
{
    public function __construct(
        private readonly EventDispatcherInterface $dispatcher,
    ) {}

    #[\Override]
    public function checkPreAuth(UserInterface $user): void
    {
        if ( ! $user instanceof HasPasswordRenewalInterface || false === $user->isPasswordRenewalRequired() || $this->isInGracePeriod($user)) {
            return;
        }

        $exception = PasswordRenewal::PLACE_RENEWAL_FORCED === $user->getPasswordRenewalState() ? new PasswordRenewalForced() : new PasswordExpired();
        $exception->setUser($user);

        throw $exception;
    }

    #[\Override]
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
        if ($user instanceof HasPasswordRenewalInterface && $user->isPasswordRenewalRequired() && $this->isInGracePeriod($user)) {
            $this->dispatcher->dispatch(new PasswordRenewalPendingEvent($user));
        }
    }

    private function isInGracePeriod(HasPasswordRenewalInterface $user): bool
    {
        $deadline = $user->getPasswordRenewalDeadline();

        return null !== $deadline && $deadline > new \DateTimeImmutable();
    }
}
