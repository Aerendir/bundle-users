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

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\AtCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\LocaleCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\NotifyCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\UrlCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * @psalm-api
 */
#[AsCommand('shq:user:password:force-renew', 'Forces every user to renew its password, whatever its age: for example after a data breach.')]
final class UserPasswordForceRenewCommand extends AbstractUserPasswordRenewalCommand
{
    public function __construct(
        PasswordRenewalManager $passwordRenewalManager,
        EntityManagerInterface $entityManager,
        NotifyCommandOption $notifyCommandOption,
        LocaleCommandOption $localeCommandOption,
        UrlCommandOption $urlCommandOption,
        private readonly AtCommandOption $atCommandOption,
    ) {
        parent::__construct($passwordRenewalManager, $entityManager, $notifyCommandOption, $localeCommandOption, $urlCommandOption);
    }

    #[\Override]
    protected function configure(): void
    {
        parent::configure();

        $this->addOption(AtCommandOption::NAME, AtCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'When the passwords expire, as a date or a relative date format ("+7 days"): until then the users log in and are warned. Without it, they cannot log in until they renew it.');
    }

    #[\Override]
    protected function find(InputInterface $input): array
    {
        return $this->passwordRenewalManager->findForceable();
    }

    #[\Override]
    protected function createAction(InputInterface $input): \Closure
    {
        // Read once: every password expires at the same moment.
        $at = $this->atCommandOption->getValueOrNull($input) ?? new \DateTimeImmutable();

        return function (HasPasswordRenewalInterface $user) use ($at): bool {
            if (false === $this->passwordRenewalManager->canForceRenewal($user)) {
                return false;
            }

            $this->passwordRenewalManager->forceRenewal($user, $at);

            return true;
        };
    }

    #[\Override]
    protected function report(int $count, InputInterface $input): string
    {
        return sprintf('%d users have to renew their password.', $count);
    }
}
