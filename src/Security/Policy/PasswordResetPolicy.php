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
 * The rules of the password reset, from `shq_users.password.reset_request`: how long a token is valid, how often a user
 * can ask for one, and how long an expired one is kept. It reads what it is given and changes nothing.
 *
 * @psalm-api
 */
final class PasswordResetPolicy
{
    /** @var int How long a token is valid, in seconds */
    public const DEFAULT_TOKEN_LIFETIME = 3600;

    /** @var int How many valid tokens a user can have at the same time */
    public const DEFAULT_MAX_ACTIVE_TOKENS = 3;

    /** @var int How long a user waits between two requests, in seconds */
    public const DEFAULT_MIN_TIME_BETWEEN_TOKENS = 180;

    /** @var string How long an expired token is kept, as a relative date format */
    public const DEFAULT_EXPIRED_TOKENS_LIFESPAN = '3 week';

    public function __construct(
        private readonly int $tokenLifetime = self::DEFAULT_TOKEN_LIFETIME,
        private readonly int $maxActiveTokens = self::DEFAULT_MAX_ACTIVE_TOKENS,
        private readonly int $minTimeBetweenTokens = self::DEFAULT_MIN_TIME_BETWEEN_TOKENS,
        private readonly string $expiredTokensLifespan = self::DEFAULT_EXPIRED_TOKENS_LIFESPAN,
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

    /**
     * Whether a user with this many valid tokens cannot ask for another one.
     */
    public function hasTooManyActiveTokens(int $activeTokens): bool
    {
        return $activeTokens >= $this->maxActiveTokens;
    }

    /**
     * Whether a request at `$now` comes too soon after the last one.
     */
    public function isRequestTooSoon(\DateTimeInterface $lastRequestedAt, \DateTimeInterface $now): bool
    {
        return abs($now->getTimestamp() - $lastRequestedAt->getTimestamp()) < $this->minTimeBetweenTokens;
    }

    /**
     * The tokens expired until this moment are no longer kept.
     */
    public function calculateExpiredTokensKeptSince(\DateTimeImmutable $now): \DateTimeImmutable
    {
        $keptSince = @$now->modify('-' . $this->expiredTokensLifespan);

        if (false === $keptSince) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a relative date format.', $this->expiredTokensLifespan));
        }

        return $keptSince;
    }
}
