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
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalRequestedEvent;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Asks a set of users to renew their password, optionally with a grace period and an email.
 *
 * @psalm-api
 */
abstract class AbstractUserPasswordRenewalCommand extends Command
{
    private const OPTION_GRACE  = 'grace';
    private const OPTION_NOTIFY = 'notify';
    private const OPTION_LOCALE = 'locale';
    private const OPTION_URL    = 'url';

    public function __construct(
        protected readonly PasswordRenewalManager $passwordRenewalManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $dispatcher,
    ) {
        parent::__construct();
    }

    /**
     * @return list<HasPasswordRenewalInterface>
     */
    abstract protected function findUsers(): array;

    abstract protected function apply(HasPasswordRenewalInterface $user, ?string $grace): void;

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption(self::OPTION_GRACE, 'g', InputOption::VALUE_REQUIRED, 'How long the users can still log in, as a relative date format ("+7 days"). Without it, they cannot log in until they renew it.')
            ->addOption(self::OPTION_NOTIFY, 'a', InputOption::VALUE_NONE, 'Dispatches PasswordRenewalRequestedEvent for each user: the app sends the email, to the address it chooses.')
            ->addOption(self::OPTION_LOCALE, null, InputOption::VALUE_REQUIRED, 'The locale of the email, passed to the event.', 'en')
            ->addOption(self::OPTION_URL, null, InputOption::VALUE_REQUIRED, 'The page of the app where the password is renewed, passed to the event.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        /** @var string|null $grace */
        $grace = $input->getOption(self::OPTION_GRACE);

        /** @var string $locale */
        $locale = $input->getOption(self::OPTION_LOCALE);

        /** @var string|null $url */
        $url = $input->getOption(self::OPTION_URL);

        $users = $this->findUsers();
        foreach ($users as $user) {
            $this->apply($user, $grace);
        }

        $this->entityManager->flush();

        if (true === $input->getOption(self::OPTION_NOTIFY)) {
            foreach ($users as $user) {
                if ($user instanceof UserInterface) {
                    $this->dispatcher->dispatch(new PasswordRenewalRequestedEvent($user, $locale, $url));
                }
            }
        }

        $io->success(sprintf('%d users have to renew their password.', count($users)));

        return self::SUCCESS;
    }
}
