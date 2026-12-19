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
 * An email confirmation token: the data it carries and their signature.
 *
 * The data are a map: the bundle puts in it the unique of the user, the email to confirm and the expiry; an app that
 * needs more extends `EmailConfirmationToken`, adds its own keys to `getData()` and reads them back in `fromData()`.
 * The signature covers all the data, the app's included.
 *
 * @psalm-api
 */
interface EmailConfirmationTokenInterface
{
    public const DATA_UNIQUE     = 'unique';
    public const DATA_EMAIL      = 'email';
    public const DATA_EXPIRES_AT = 'expiresAt';

    /**
     * Builds the token from its data and their signature, checking that the data are formally correct.
     *
     * @param array<string, mixed> $data
     */
    public static function fromData(array $data, string $signature): static;

    /**
     * The data the token carries, and the signature covers.
     *
     * @return array<string, mixed>
     */
    public function getData(): array;

    /**
     * The unique of the user the token was created for.
     */
    public function getUnique(): string;

    /**
     * The email the token confirms.
     */
    public function getConfirmingEmail(): string;

    public function getExpiresAt(): \DateTimeImmutable;

    public function isExpired(\DateTimeImmutable $now): bool;

    /**
     * The signature of the data, raw: `TokenEncoder` encodes it.
     */
    public function getSignature(): string;
}
