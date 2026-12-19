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
 * Turns the string of an email confirmation token into an `EmailConfirmationToken`, and has its values validated.
 *
 * It does not check the expiry nor the signature: an app can use it to read a token for its own needs.
 *
 * @psalm-api
 */
final class EmailConfirmationTokenDecoder
{
    public function __construct(
        private readonly EmailConfirmationTokenValidator $validator,
    ) {}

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

        $decoded = new EmailConfirmationToken($data[0], $data[1], (new \DateTimeImmutable())->setTimestamp($data[2]), $payload, $signature);
        $this->validator->validate($decoded);

        return $decoded;
    }
}
