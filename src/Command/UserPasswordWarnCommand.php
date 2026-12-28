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
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Asks the manager to record the warning of each password about to expire, saves it, and asks the manager to dispatch it:
 * the app sends it.
 *
 * @psalm-api
 */
#[AsCommand('shq:user:password:warn', 'Warns, once per expiry, the users whose password is about to expire: dispatches PasswordExpiryWarningEvent, and the app sends the email. Run it from a cron, for example once a day.')]
final class UserPasswordWarnCommand extends AbstractOneUserAtATimeCommand
{
    public function __construct(
        private readonly PasswordRenewalManager $passwordRenewalManager,
        EntityManagerInterface $entityManager,
        private readonly LocaleCommandOption $localeCommandOption,
        private readonly UrlCommandOption $urlCommandOption,
    ) {
        parent::__construct($entityManager);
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
        $style  = new SymfonyStyle($input, $output);
        $now    = new \DateTimeImmutable();
        $users  = $this->passwordRenewalManager->findExpiring($now);

        $handle = function (HasPasswordRenewalInterface $user) use ($locale, $url, $now): bool {
            $notification = $user instanceof UserInterface ? $this->passwordRenewalManager->recordExpiryWarning($user, $now) : null;

            if ( ! $user instanceof UserInterface || null === $notification) {
                return false;
            }

            // The email leaves after the saving: it names a notification that has to exist.
            $this->entityManager->flush();
            $this->passwordRenewalManager->dispatchExpiryWarning($user, $notification, $locale, $url);

            return true;
        };

        $warned = $this->handleOneByOne($users, $handle, $style);
        $report = sprintf('%d users were warned that their password is about to expire.', $warned);
        $style->success($report);

        return self::SUCCESS;
    }
}
