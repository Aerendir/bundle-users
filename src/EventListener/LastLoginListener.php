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

namespace SerendipityHQ\Bundle\UsersBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\LastLoginManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasLastLoginInterface;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

/**
 * Records the login of a user, on every firewall and for every authenticator that says it is interactive.
 *
 * `LoginSuccessEvent` would not do: Symfony dispatches it also for each request that carries a token, as a JWT, which is
 * not a login.
 *
 * @psalm-api
 */
final class LastLoginListener
{
    public function __construct(
        private readonly LastLoginManager $lastLoginManager,
        private readonly EntityManagerInterface $entityManager,
    ) {}

    public function onInteractiveLogin(InteractiveLoginEvent $event): void
    {
        $user = $event->getAuthenticationToken()->getUser();

        if ($user instanceof HasLastLoginInterface) {
            $this->lastLoginManager->record($user);
            $this->entityManager->flush();
        }
    }
}
