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
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * A command that changes many users and has an email sent to each: it finishes with a user, email included, before it
 * touches the next.
 *
 * @psalm-api
 */
abstract class AbstractOneUserAtATimeCommand extends Command
{
    public function __construct(
        protected readonly EntityManagerInterface $entityManager,
    ) {
        parent::__construct();
    }

    /**
     * One user at a time, on purpose: each is saved and told before the next is touched. It is slower than saving them all
     * together, and safer: a command does not find again the users it already saved, so an interruption after a single
     * saving would leave without the email everyone not told yet. This way it can cost the email of the user at hand alone,
     * and running the command again reaches all the others.
     *
     * @param list<HasPasswordRenewalInterface>           $users
     * @param \Closure(HasPasswordRenewalInterface): bool $handle Changes a user, saves it and has it told; false when the user, read again, no longer needs it
     *
     * @return int How many users were handled
     */
    protected function handleOneByOne(array $users, \Closure $handle, SymfonyStyle $style): int
    {
        $identifiers = $this->listIdentifiers($users);
        $count       = 0;

        // From here on the users are read again one at a time: every flush goes through all the ones the entity manager
        // holds, so it has to hold one.
        $this->entityManager->clear();

        foreach ($style->progressIterate($identifiers) as [$class, $identifier]) {
            $user = $this->entityManager->find($class, $identifier);

            if ($user instanceof HasPasswordRenewalInterface && true === $handle($user)) {
                ++$count;
            }

            $this->entityManager->clear();
        }

        return $count;
    }

    /**
     * What is needed to read each user again.
     *
     * @param list<HasPasswordRenewalInterface> $users
     *
     * @return list<array{class-string, array<string, mixed>}>
     */
    private function listIdentifiers(array $users): array
    {
        $identifiers = [];
        foreach ($users as $user) {
            $metadata      = $this->entityManager->getClassMetadata($user::class);
            $identifiers[] = [$metadata->getName(), $metadata->getIdentifierValues($user)];
        }

        return $identifiers;
    }
}
