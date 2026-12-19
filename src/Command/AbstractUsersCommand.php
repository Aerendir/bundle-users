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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Arguments\UniqueCommandArgument;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\ProviderCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerRegistry;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

abstract class AbstractUsersCommand extends Command
{
    /** @var string The title to print when starting the command */
    protected static string $title;

    protected string $unique;
    protected string $provider;
    protected SymfonyStyle $io;

    public function __construct(
        protected EntityManagerInterface $entityManager,
        protected UsersManagerRegistry $usersManagerRegistry,
        protected readonly UniqueCommandArgument $uniqueCommandArgument,
        protected readonly ProviderCommandOption $providerCommandOption,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument(UniqueCommandArgument::NAME, InputArgument::REQUIRED, 'The value to use with the unique field.')
            ->addOption(ProviderCommandOption::NAME, ProviderCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'The provider of "security.providers" to use, when there is more than one.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->io = new SymfonyStyle($input, $output);

        $this->io->title(static::$title);

        $unique = $this->uniqueCommandArgument->getValue($input);

        $this->unique = $unique;

        $provider          = $this->providerCommandOption->getValueOrNull($input);
        $availableManagers = \array_keys($this->usersManagerRegistry->getManagers());
        if (null === $provider) {
            if (1 < \count($availableManagers)) {
                $message = sprintf('There is more than one provider configured in your "security.providers". Please, pass the option --provider to the command to use the right one. Available providers are: %s', \implode(', ', $availableManagers));
                $this->io->error($message);

                return self::FAILURE;
            }

            $provider = $availableManagers[0];
        }

        if (false === \is_string($provider)) {
            $message = 'Impossible to find a suitable user provider: please, check your security configuration.';
            $this->io->error($message);

            return self::FAILURE;
        }

        $this->provider = $provider;

        if (false === $this->usersManagerRegistry->hasProvider($this->provider)) {
            $message = sprintf('The provider "%s" you passed is not configured in your "security.providers". Available providers are: %s', $provider, \implode(', ', $availableManagers));
            $this->io->error($message);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
