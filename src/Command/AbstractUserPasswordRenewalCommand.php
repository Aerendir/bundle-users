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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\UrlCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Asks `PasswordRenewalManager` to act on the passwords of a set of users, saves them, and optionally asks it to tell
 * the users. It only maps the input: the work is the manager's.
 *
 * @psalm-api
 */
abstract class AbstractUserPasswordRenewalCommand extends Command
{
    public function __construct(
        protected readonly PasswordRenewalManager $passwordRenewalManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly NotifyCommandOption $notifyCommandOption,
        private readonly LocaleCommandOption $localeCommandOption,
        private readonly UrlCommandOption $urlCommandOption,
    ) {
        parent::__construct();
    }

    /**
     * Acts on the passwords, through the manager, without flushing.
     *
     * @return list<HasPasswordRenewalInterface> The users acted on
     */
    abstract protected function act(InputInterface $input): array;

    /**
     * What the command says once done.
     */
    abstract protected function report(int $count, InputInterface $input): string;

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption(NotifyCommandOption::NAME, NotifyCommandOption::SHORTCUT, InputOption::VALUE_NONE, 'Dispatches PasswordRenewalRequestedEvent for each user: the app sends the email, to the address it chooses.')
            ->addOption(LocaleCommandOption::NAME, LocaleCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'The locale of the email, passed to the event.', LocaleCommandOption::DEFAULT)
            ->addOption(UrlCommandOption::NAME, UrlCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'The page of the app where the password is renewed, passed to the event.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $users = $this->act($input);
        $this->entityManager->flush();

        if (true === $this->notifyCommandOption->getValue($input)) {
            $this->passwordRenewalManager->requestRenewal($users, $this->localeCommandOption->getValue($input), $this->urlCommandOption->getValueOrNull($input));
        }

        (new SymfonyStyle($input, $output))->success($this->report(count($users), $input));

        return self::SUCCESS;
    }
}
