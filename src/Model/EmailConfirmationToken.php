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

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;

/**
 * The email confirmation token of the bundle: the unique of the user, the email to confirm, the expiry and the signature.
 *
 * It cannot exist if it is not formally correct. Reading a token does not mean trusting it, though:
 * `EmailConfirmationManager::confirmWithToken()` checks its expiry and its signature before confirming anything.
 *
 * An app that extends it to carry more data keeps the constructor compatible and overrides `fromData()` and `getData()`.
 *
 * @phpstan-consistent-constructor
 *
 * @psalm-consistent-constructor
 *
 * @psalm-api
 */
class EmailConfirmationToken implements EmailConfirmationTokenInterface
{
    public function __construct(
        protected readonly string $unique,
        protected readonly string $email,
        protected readonly \DateTimeImmutable $expiresAt,
        protected readonly string $signature,
    ) {
        if ('' === trim($this->unique)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation has no user.');
        }

        if (false === filter_var($this->email, FILTER_VALIDATE_EMAIL)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation does not carry a valid email.');
        }

        if ('' === $this->signature) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not signed.');
        }
    }

    #[\Override]
    public static function fromData(array $data, string $signature): static
    {
        $unique    = $data[self::DATA_UNIQUE]     ?? null;
        $email     = $data[self::DATA_EMAIL]      ?? null;
        $expiresAt = $data[self::DATA_EXPIRES_AT] ?? null;

        if ( ! is_string($unique) || ! is_string($email) || ! is_int($expiresAt)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        $expiry = (new \DateTimeImmutable())->setTimestamp($expiresAt);

        return new static($unique, $email, $expiry, $signature);
    }

    #[\Override]
    public function getData(): array
    {
        return [
            self::DATA_UNIQUE     => $this->unique,
            self::DATA_EMAIL      => $this->email,
            self::DATA_EXPIRES_AT => $this->expiresAt->getTimestamp(),
        ];
    }

    #[\Override]
    public function getUnique(): string
    {
        return $this->unique;
    }

    #[\Override]
    public function getConfirmingEmail(): string
    {
        return $this->email;
    }

    #[\Override]
    public function getExpiresAt(): \DateTimeImmutable
    {
        return $this->expiresAt;
    }

    #[\Override]
    public function isExpired(\DateTimeImmutable $now): bool
    {
        return $this->expiresAt <= $now;
    }

    #[\Override]
    public function getSignature(): string
    {
        return $this->signature;
    }
}
