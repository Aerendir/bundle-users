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

namespace SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation;

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;

/**
 * Signs the token of an email confirmation, and checks the signature of a decoded one.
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

    public function verify(EmailConfirmationToken $token, string $state): void
    {
        if (false === hash_equals($this->sign($token->getPayload(), $state), $token->getSignature())) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }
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
