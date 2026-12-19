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

namespace SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation;

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;

/**
 * The format of an email confirmation token: turns a token into the string put in the link, and the string back into a
 * token. The data and the signature travel in base64url, separated by a dot.
 *
 * Decoding does not check the expiry nor the signature: an app can use it to read a token for its own needs.
 *
 * @psalm-api
 */
class TokenEncoder
{
    /**
     * @param class-string<EmailConfirmationTokenInterface> $tokenFqn The fully qualified namespace of the class of the tokens it decodes
     */
    public function __construct(
        protected readonly string $tokenFqn,
    ) {}

    public function encode(EmailConfirmationTokenInterface $token): string
    {
        $data      = $token->getData();
        $json      = json_encode($data, JSON_THROW_ON_ERROR);
        $payload   = self::toBase64Url($json);
        $signature = self::toBase64Url($token->getSignature());

        return $payload . '.' . $signature;
    }

    public function decode(string $token): EmailConfirmationTokenInterface
    {
        $parts = explode('.', $token);
        if (2 !== count($parts)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        [$payload, $encodedSignature] = $parts;

        $json      = self::fromBase64Url($payload);
        $signature = self::fromBase64Url($encodedSignature);
        $data      = null === $json ? null : json_decode($json, true);

        if ( ! is_array($data) || null === $signature) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is malformed.');
        }

        /** @var array<string, mixed> $data */
        return $this->tokenFqn::fromData($data, $signature);
    }

    private static function toBase64Url(string $value): string
    {
        $base64 = base64_encode($value);

        return rtrim(strtr($base64, '+/', '-_'), '=');
    }

    private static function fromBase64Url(string $value): ?string
    {
        $base64  = strtr($value, '-_', '+/');
        $decoded = base64_decode($base64, true);

        return false === $decoded ? null : $decoded;
    }
}
