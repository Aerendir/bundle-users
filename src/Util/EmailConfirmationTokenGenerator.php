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

namespace SerendipityHQ\Bundle\UsersBundle\Util;

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;

/**
 * Signs and reads the token of an email confirmation.
 *
 * The token carries the unique of the user, the email being confirmed and its expiry; its signature also covers the state
 * of the confirmation, so it stops working once the email is confirmed.
 *
 * @internal
 */
final class EmailConfirmationTokenGenerator
{
    public function __construct(
        private readonly string $appSecret,
    ) {}

    public function create(string $unique, string $email, string $state, \DateTimeImmutable $expiresAt): string
    {
        $payload = self::encode(json_encode([$unique, $email, $expiresAt->getTimestamp()], JSON_THROW_ON_ERROR));

        return $payload . '.' . $this->sign($payload, $state);
    }

    /**
     * Reads the unique of the user from the token, without checking its signature: check it with `verify()` once the
     * user is loaded.
     */
    public function readUnique(string $token, \DateTimeImmutable $now): string
    {
        [$unique, , $expiresAt] = $this->decode($token);

        if ($expiresAt <= $now->getTimestamp()) {
            throw new EmailConfirmationTokenExpired('The token of the email confirmation is expired.');
        }

        return $unique;
    }

    /**
     * Reads the email the token confirms.
     */
    public function readEmail(string $token): string
    {
        return $this->decode($token)[1];
    }

    public function verify(string $token, string $state): void
    {
        $this->decode($token);
        $parts     = explode('.', $token);
        $payload   = $parts[0];
        $signature = $parts[1] ?? '';

        if (false === hash_equals($this->sign($payload, $state), $signature)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }
    }

    /**
     * @return array{0: string, 1: string, 2: int}
     */
    private function decode(string $token): array
    {
        $parts = explode('.', $token);
        if (2 !== count($parts)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        $json = base64_decode(strtr($parts[0], '-_', '+/'), true);
        $data = false === $json ? null : json_decode($json, true);

        if ( ! is_array($data) || ! isset($data[0], $data[1], $data[2]) || ! is_string($data[0]) || ! is_string($data[1]) || ! is_int($data[2])) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        return [$data[0], $data[1], $data[2]];
    }

    private function sign(string $payload, string $state): string
    {
        return self::encode(hash_hmac('sha256', json_encode([$payload, $state], JSON_THROW_ON_ERROR), $this->appSecret, true));
    }

    private static function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
