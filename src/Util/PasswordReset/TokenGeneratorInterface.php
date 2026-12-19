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
 * Creates a password reset token: activates the stored one and returns the part that travels in the link.
 *
 * @psalm-api
 */
interface TokenGeneratorInterface
{
    public function create(PasswordResetTokenInterface $resetToken, \DateTimeImmutable $expiresAt): PasswordResetTokenPublic;
}
