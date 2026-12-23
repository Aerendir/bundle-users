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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\UrlCommandOption;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Asks the manager to record, a batch at a time, the warning of each password about to expire, saves each batch, and
 * asks the manager to dispatch the warnings: the app sends them. It loops only to save and free each batch, which is
 * the input mapper's to do.
 *
 * @psalm-api
 */
#[AsCommand('shq:user:password:warn', 'Warns, once per expiry, the users whose password is about to expire: dispatches PasswordExpiryWarningEvent, and the app sends the email. Run it from a cron, for example once a day.')]
final class UserPasswordWarnCommand extends Command
{
    /** How many users a batch reads: the entity manager is cleared after each. */
    public const BATCH_SIZE = 200;

    public function __construct(
        private readonly PasswordRenewalManager $passwordRenewalManager,
        private readonly EntityManagerInterface $entityManager,
        private readonly LocaleCommandOption $localeCommandOption,
        private readonly UrlCommandOption $urlCommandOption,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption(LocaleCommandOption::NAME, LocaleCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'The locale of the email, passed to the event.', LocaleCommandOption::DEFAULT)
            ->addOption(UrlCommandOption::NAME, UrlCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, 'The page of the app where the password is renewed, passed to the event.');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $locale = $this->localeCommandOption->getValue($input);
        $url    = $this->urlCommandOption->getValueOrNull($input);
        $now    = new \DateTimeImmutable();
        $warned = 0;
        $offset = 0;

        do {
            $warnings = $this->passwordRenewalManager->recordExpiryWarnings($offset, self::BATCH_SIZE, $now);
            $this->entityManager->flush();
            $this->passwordRenewalManager->dispatchExpiryWarnings($warnings, $locale, $url);
            $this->entityManager->clear();

            $warned += \count($warnings->warnings);
            $offset += self::BATCH_SIZE;
        } while (self::BATCH_SIZE === $warnings->read);

        (new SymfonyStyle($input, $output))->success(sprintf('%d users were warned that their password is about to expire.', $warned));

        return self::SUCCESS;
    }
}
