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
 * Creates the signed token of an email confirmation.
 *
 * @psalm-api
 */
interface TokenGeneratorInterface
{
    public function create(HasEmailConfirmationInterface $user, string $email, \DateTimeImmutable $expiresAt): EmailConfirmationTokenInterface;
}
