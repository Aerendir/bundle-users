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
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Asks `PasswordRenewalManager` to act on the passwords of a set of users, one user at a time, and optionally asks it to
 * tell them. It only maps the input: the work is the manager's.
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
     * @return list<HasPasswordRenewalInterface> The users to act on
     */
    abstract protected function find(InputInterface $input): array;

    /**
     * What to do to each user, through the manager, without flushing: false when the user, read again, no longer needs it.
     *
     * @return \Closure(HasPasswordRenewalInterface): bool
     */
    abstract protected function createAction(InputInterface $input): \Closure;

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
        $action = $this->createAction($input);
        $notify = $this->notifyCommandOption->getValue($input);
        $locale = $this->localeCommandOption->getValue($input);
        $url    = $this->urlCommandOption->getValueOrNull($input);
        $style  = new SymfonyStyle($input, $output);
        $count  = 0;

        $users       = $this->find($input);
        $identifiers = $this->listIdentifiers($users);

        // From here on the users are read again one at a time: every flush goes through all the ones the entity manager
        // holds, so it has to hold one.
        $this->entityManager->clear();

        // One user at a time, on purpose: each is saved and told before the next is touched. It is slower than saving them
        // all together, and safer: the command does not find again the users it already saved, so an interruption after a
        // single saving would leave without the email everyone not told yet. This way it can cost the email of the user at
        // hand alone, and running the command again reaches all the others.
        foreach ($style->progressIterate($identifiers) as [$class, $identifier]) {
            $user = $this->entityManager->find($class, $identifier);

            if ($user instanceof HasPasswordRenewalInterface && true === $action($user)) {
                $this->saveAndTell($user, $notify, $locale, $url);
                ++$count;
            }

            $this->entityManager->clear();
        }

        $report = $this->report($count, $input);
        $style->success($report);

        return self::SUCCESS;
    }

    /**
     * The email leaves after the saving: it names a notification that has to exist, and tells what has to be true.
     */
    private function saveAndTell(HasPasswordRenewalInterface $user, bool $notify, string $locale, ?string $url): void
    {
        if (false === $notify || ! $user instanceof UserInterface) {
            $this->entityManager->flush();

            return;
        }

        $notification = $this->passwordRenewalManager->recordRenewalRequest($user);
        $this->entityManager->flush();
        $this->passwordRenewalManager->dispatchRenewalRequest($user, $notification, $locale, $url);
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
