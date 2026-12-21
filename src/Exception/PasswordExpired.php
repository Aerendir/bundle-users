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

namespace SerendipityHQ\Bundle\UsersBundle\Exception;

use Symfony\Component\Security\Core\Exception\AccountStatusException;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Thrown at login when the password of the user is expired, and its grace period is over.
 */
final class PasswordExpired extends AccountStatusException
{
    public function __construct(UserInterface $user)
    {
        parent::__construct('The password of the user is expired, and its grace period is over.');
        $this->setUser($user);
    }

    /**
     * A key, not a message: the app translates it into the user's language.
     */
    #[\Override]
    public function getMessageKey(): string
    {
        return 'PASSWORD_EXPIRED';
    }
}
