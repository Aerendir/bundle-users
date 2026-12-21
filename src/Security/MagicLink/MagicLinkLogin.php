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

use Symfony\Contracts\Service\ResetInterface;

/**
 * Remembers, for the request being handled, that the user is logging in with a magic link, and whether its email was
 * confirmed by it: `MagicLinkLoginListener` writes it before the user checkers run, the checkers and the listener read it.
 *
 * @psalm-api
 */
final class MagicLinkLogin implements ResetInterface
{
    private bool $magicLinkLogin = false;
    private bool $emailConfirmed = false;

    public function markMagicLinkLogin(): void
    {
        $this->magicLinkLogin = true;
    }

    public function isMagicLinkLogin(): bool
    {
        return $this->magicLinkLogin;
    }

    public function markEmailConfirmed(): void
    {
        $this->emailConfirmed = true;
    }

    public function isEmailConfirmed(): bool
    {
        return $this->emailConfirmed;
    }

    #[\Override]
    public function reset(): void
    {
        $this->magicLinkLogin = false;
        $this->emailConfirmed = false;
    }
}
