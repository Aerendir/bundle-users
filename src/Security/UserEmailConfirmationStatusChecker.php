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

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailNotConfirmed;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuses the login of a user that has not confirmed its email.
 *
 * The bundle does not register it on any firewall: the app chooses to, with the firewall's `user_checker` option or,
 * when it has more checkers, with the tag `security.user_checker.<firewall>`. Leaving it out lets the app decide what
 * an unconfirmed user can do.
 */
final class UserEmailConfirmationStatusChecker implements UserCheckerInterface
{
    #[\Override]
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof HasEmailConfirmationInterface && false === $user->isEmailConfirmed()) {
            $exception = new EmailNotConfirmed();
            $exception->setUser($user);

            throw $exception;
        }
    }

    #[\Override]
    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void
    {
    }
}
