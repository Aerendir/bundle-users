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

namespace SerendipityHQ\Bundle\UsersBundle\Security\MagicLink;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\EmailConfirmationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Security\Http\Authenticator\AuthenticatorInterface;
use Symfony\Component\Security\Http\Authenticator\Debug\TraceableAuthenticator;
use Symfony\Component\Security\Http\Authenticator\LoginLinkAuthenticator;
use Symfony\Component\Security\Http\Event\CheckPassportEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

/**
 * Handles the logins made with a magic link (Symfony's login link), on every firewall that has one.
 *
 * Before the user checkers run, it remembers that the login comes from a magic link and confirms the email of the user:
 * the user clicked a link sent to its email, which proves it owns it. The confirmation is saved only when the login
 * succeeds: when a checker refuses the user, nothing is saved.
 *
 * @psalm-api
 */
final class MagicLinkLoginListener implements EventSubscriberInterface
{
    /** Before UserCheckerListener, which runs the user checkers at 256. */
    public const PRIORITY = 512;

    public function __construct(
        private readonly MagicLinkLogin $magicLinkLogin,
        private readonly EmailConfirmationManager $emailConfirmationManager,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    #[\Override]
    public static function getSubscribedEvents(): array
    {
        return [
            CheckPassportEvent::class => ['onCheckPassport', self::PRIORITY],
            LoginSuccessEvent::class  => 'onLoginSuccess',
        ];
    }

    public function onCheckPassport(CheckPassportEvent $event): void
    {
        $authenticator = $event->getAuthenticator();

        if (false === self::isLoginLink($authenticator)) {
            return;
        }

        $this->magicLinkLogin->markMagicLinkLogin();

        $passport = $event->getPassport();
        $user     = $passport->getUser();

        if ($user instanceof HasEmailConfirmationInterface && $this->emailConfirmationManager->canConfirm($user)) {
            $this->emailConfirmationManager->confirm($user);
            $this->magicLinkLogin->markEmailConfirmed();
        }
    }

    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $authenticator = $event->getAuthenticator();

        if (self::isLoginLink($authenticator) && $this->magicLinkLogin->isEmailConfirmed()) {
            $this->entityManager->flush();
        }
    }

    private static function isLoginLink(AuthenticatorInterface $authenticator): bool
    {
        // In debug, Symfony wraps every authenticator.
        if ($authenticator instanceof TraceableAuthenticator) {
            $authenticator = $authenticator->getAuthenticator();
        }

        return $authenticator instanceof LoginLinkAuthenticator;
    }
}
