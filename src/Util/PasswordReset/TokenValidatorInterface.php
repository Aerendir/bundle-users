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

namespace SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset;

use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;

/**
 * Checks that the token of a link matches the stored one.
 *
 * @psalm-api
 */
interface TokenValidatorInterface
{
    public function validate(PasswordResetTokenInterface $resetToken, PasswordResetTokenPublic $token): void;
}
