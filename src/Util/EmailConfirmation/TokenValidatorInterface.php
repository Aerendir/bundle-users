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

namespace SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation;

use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;

/**
 * Checks that a token is valid for a user: created for it, and signed by this app on the current state of its confirmation.
 *
 * @psalm-api
 */
interface TokenValidatorInterface
{
    public function validate(HasEmailConfirmationInterface $user, EmailConfirmationTokenInterface $token): void;
}
