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
 * The format of an email confirmation token: turns an `EmailConfirmationToken` into the string put in the link, and the
 * string back into a token, whose values it has validated.
 *
 * Decoding does not check the expiry nor the signature: an app can use it to read a token for its own needs.
 *
 * @psalm-api
 */
final class TokenEncoder
{
    public function __construct(
        private readonly TokenValidator $validator,
    ) {}

    public function encode(EmailConfirmationToken $token): string
    {
        $expiresAt = $token->getExpiresAt();
        $json      = json_encode([$token->getUnique(), $token->getEmail(), $expiresAt->getTimestamp()], JSON_THROW_ON_ERROR);
        $payload   = rtrim(strtr(base64_encode($json), '+/', '-_'), '=');

        return $payload . '.' . $token->getSignature();
    }

    public function decode(string $token): EmailConfirmationToken
    {
        $parts = explode('.', $token);
        if (2 !== count($parts)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        [$payload, $signature] = $parts;

        $json = base64_decode(strtr($payload, '-_', '+/'), true);
        $data = false === $json ? null : json_decode($json, true);

        if ( ! is_array($data) || ! isset($data[0], $data[1], $data[2]) || ! is_string($data[0]) || ! is_string($data[1]) || ! is_int($data[2])) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        $expiresAt = (new \DateTimeImmutable())->setTimestamp($data[2]);
        $decoded   = new EmailConfirmationToken($data[0], $data[1], $expiresAt, $signature);
        $this->validator->validate($decoded);

        return $decoded;
    }
}
