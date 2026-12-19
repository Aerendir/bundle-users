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
#[AsCommand('shq:user:password:force-renew', 'Forces every user to renew its password, whatever its age: for example after a data breach.')]
final class UserPasswordForceRenewCommand extends AbstractUserPasswordRenewalCommand
{
    #[\Override]
    protected function findUsers(): array
    {
        return $this->passwordRenewalManager->findForceable();
    }

    #[\Override]
    protected function apply(HasPasswordRenewalInterface $user, ?string $grace): void
    {
        $this->passwordRenewalManager->forceRenewal($user, $grace);
    }
}
