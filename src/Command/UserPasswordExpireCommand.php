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

namespace SerendipityHQ\Bundle\UsersBundle\Command;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * @psalm-api
 */
#[AsCommand('shq:user:password:expire', 'Expires the passwords older than "shq_users.password.max_age".')]
final class UserPasswordExpireCommand extends AbstractUserPasswordRenewalCommand
{
    #[\Override]
    protected function findUsers(): array
    {
        return $this->passwordRenewalManager->findOutdated();
    }

    #[\Override]
    protected function apply(HasPasswordRenewalInterface $user, ?string $grace): void
    {
        $this->passwordRenewalManager->expire($user, $grace);
    }
}
