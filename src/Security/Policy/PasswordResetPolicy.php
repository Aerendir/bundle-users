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

namespace SerendipityHQ\Bundle\UsersBundle\Security\Policy;

/**
 * How long the token of a password reset is valid, and so when it expires, from
 * `shq_users.password.reset_request.token_lifetime`.
 *
 * @psalm-api
 */
final class PasswordResetPolicy
{
    /** @var int How long a token is valid when the configuration does not say it, in seconds */
    public const DEFAULT_TOKEN_LIFETIME = 3600;

    public function __construct(
        private readonly int $tokenLifetime = self::DEFAULT_TOKEN_LIFETIME,
    ) {}

    /**
     * How long a token is valid, in seconds.
     */
    public function getTokenLifetime(): int
    {
        return $this->tokenLifetime;
    }

    /**
     * When a token activated at `$activatedAt` expires.
     */
    public function calculateTokenExpiresAt(\DateTimeImmutable $activatedAt): \DateTimeImmutable
    {
        return $activatedAt->add(new \DateInterval(sprintf('PT%dS', $this->tokenLifetime)));
    }
}
