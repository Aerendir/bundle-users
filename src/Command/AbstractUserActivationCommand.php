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
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Security\Core\User\UserInterface;

abstract class AbstractUserActivationCommand extends AbstractUserCommand
{
    /** @var HasActivationInterface|UserInterface */
    protected $user;

    public function __construct(
        EntityManagerInterface $entityManager,
        UsersManagerRegistry $usersManagerRegistry,
        protected readonly ActivationManager $activationManager,
    ) {
        parent::__construct($entityManager, $usersManagerRegistry);
    }

    /**
     * The user, once `execute()` checked it has an activation.
     */
    protected function getUserWithActivation(): HasActivationInterface
    {
        if ( ! $this->user instanceof HasActivationInterface) {
            throw new \LogicException('The user was not checked: call execute() first.');
        }

        return $this->user;
    }

    /**
     * Says the user is already in the state asked, when it is.
     */
    protected function isAlreadyDone(bool $can, string $done): bool
    {
        if ($can) {
            return false;
        }

        $this->io->warning(sprintf('User %s is already %s.', $this->unique, $done));

        return true;
    }

    /**
     * Saves the user changed by the manager, and says so.
     */
    protected function done(string $done): int
    {
        $this->entityManager->flush();
        $this->io->success(sprintf('User %s %s.', $this->unique, $done));

        return self::SUCCESS;
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $initialized = parent::execute($input, $output);
        if (0 !== $initialized) {
            return (int) $initialized;
        }

        if ( ! $this->user instanceof HasActivationInterface) {
            $message = sprintf('User class "%s" must implement interface "%s".', $this->user::class, HasActivationInterface::class);
            $this->io->error($message);

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
