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

namespace SerendipityHQ\Bundle\UsersBundle\Model;

/**
 * An email confirmation token, decoded: what it says, and the parts its signature is checked on.
 *
 * Reading a token does not mean trusting it: `EmailConfirmationManager::confirmWithToken()` checks its expiry and its
 * signature before confirming anything.
 */
final class EmailConfirmationToken
{
    public function __construct(
        private readonly string $unique,
        private readonly string $email,
        private readonly \DateTimeImmutable $expiresAt,
        private readonly string $payload,
        private readonly string $signature,
    ) {}

    /**
     * The unique of the user the token was created for.
     */
    public function getUnique(): string
    {
        return $this->unique;
    }

    /**
     * The email the token confirms.
     */
    public function getEmail(): string
    {
        return $this->email;
    }

    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->expiresAt <= $now;
    }

    /**
     * The encoded part of the token the signature covers.
     */
    public function getPayload(): string
    {
        return $this->payload;
    }

    public function getSignature(): string
    {
        return $this->signature;
    }
}
