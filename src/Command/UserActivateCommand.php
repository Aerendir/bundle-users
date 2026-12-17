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
use SerendipityHQ\Bundle\UsersBundle\Manager\ActivationManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerRegistry;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand('shq:user:activate', 'Activates a user.')]
final class UserActivateCommand extends AbstractUserActivationCommand
{
    protected static string $title = 'Activate user';

    public function __construct(EntityManagerInterface $entityManager, UsersManagerRegistry $usersManagerRegistry, ActivationManager $activationManager)
    {
        parent::__construct($entityManager, $usersManagerRegistry, $activationManager);
    }

    protected function configure(): void
    {
        parent::configure();
        $this->setHelp(<<<'EOT'
The <info>%command.name%</info> command activates the user:

  <info>php %command.full_name% Aerendir</info>
EOT);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $initialized = parent::execute($input, $output);
        if (0 !== $initialized) {
            return (int) $initialized;
        }

        $user = $this->user;
        if ( ! $user instanceof HasActivationInterface) {
            return self::FAILURE;
        }

        $canActivate = $this->activationManager->canActivate($user);
        if (false === $canActivate) {
            $this->io->warning(sprintf('User %s is already activated.', $this->unique));

            return self::SUCCESS;
        }

        $this->activationManager->activate($user);
        $this->entityManager->flush();

        $this->io->success(sprintf('User %s activated.', $this->unique));

        return self::SUCCESS;
    }
}
