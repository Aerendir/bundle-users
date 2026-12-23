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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\LocaleCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\NotifyCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\RecomputeCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\UrlCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

/**
 * @psalm-api
 */
#[AsCommand('shq:user:password:expire', 'Marks as expired the passwords whose expiry has come; with --recompute, sets when each valid password expires from the current "shq_users.password.max_age".')]
final class UserPasswordExpireCommand extends AbstractUserPasswordRenewalCommand
{
    public function __construct(
        PasswordRenewalManager $passwordRenewalManager,
        EntityManagerInterface $entityManager,
        NotifyCommandOption $notifyCommandOption,
        LocaleCommandOption $localeCommandOption,
        UrlCommandOption $urlCommandOption,
        private readonly RecomputeCommandOption $recomputeCommandOption,
    ) {
        parent::__construct($passwordRenewalManager, $entityManager, $notifyCommandOption, $localeCommandOption, $urlCommandOption);
    }

    #[\Override]
    protected function configure(): void
    {
        parent::configure();

        $this->addOption(RecomputeCommandOption::NAME, RecomputeCommandOption::SHORTCUT, InputOption::VALUE_NONE, 'Sets when each valid password expires from the current "shq_users.password.max_age", after it changed. Without it, a new max_age applies from the next change of each password.');
    }

    #[\Override]
    protected function act(InputInterface $input): array
    {
        return true === $this->recomputeCommandOption->getValue($input)
            ? $this->passwordRenewalManager->recomputeExpiries()
            : $this->passwordRenewalManager->expireOutdated();
    }

    #[\Override]
    protected function report(int $count, InputInterface $input): string
    {
        return true === $this->recomputeCommandOption->getValue($input)
            ? sprintf('%d passwords have a new expiry.', $count)
            : sprintf('%d passwords expired.', $count);
    }
}
