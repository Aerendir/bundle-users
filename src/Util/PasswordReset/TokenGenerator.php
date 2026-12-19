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

namespace SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset;

use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\ResetPasswordTokenComponents;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\String\ByteString;

/**
 * Creates the token of a password reset, and checks the public token a user brings back against the stored one.
 *
 * Some of the cryptographic strategies were taken from
 * https://paragonie.com/blog/2017/02/split-tokens-token-based-authentication-protocols-without-side-channels.
 *
 * @author Jesse Rushlow <jr@rushlow.dev>
 * @author Ryan Weaver   <ryan@symfonycasts.com>
 * @author Adamo Crespi <aerendir@serendipityhq.com>
 *
 * @internal
 */
final class TokenGenerator
{
    public function __construct(
        private readonly string $appSecret,
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly string $userIdentifierProperty,
    ) {}

    public function create(UserInterface $user, \DateTimeImmutable $expiresAt): ResetPasswordTokenComponents
    {
        $verifier    = ByteString::fromRandom(ResetPasswordTokenComponents::TOKEN_VERIFIER_LENGTH)->toString();
        $selector    = ByteString::fromRandom(ResetPasswordTokenComponents::TOKEN_SELECTOR_LENGTH)->toString();
        $hashedToken = $this->hash($user, $expiresAt, $verifier);

        return new ResetPasswordTokenComponents($selector, $verifier, $hashedToken);
    }

    public function verify(PasswordResetTokenInterface $token, string $publicToken): void
    {
        $user      = $token->getUser();
        $expiresAt = $token->getExpiresAt();
        $verifier  = ResetPasswordTokenComponents::extractVerifierFromPublicToken($publicToken);
        $expected  = $this->hash($user, $expiresAt, $verifier);

        if (false === \hash_equals($token->getHashedToken(), $expected)) {
            throw new PasswordResetTokenInvalid();
        }
    }

    private function hash(UserInterface $user, \DateTimeInterface $expiresAt, string $verifier): string
    {
        $userIdentifier = $this->propertyAccessor->getValue($user, $this->userIdentifierProperty);
        $encodedData    = json_encode([$verifier, $userIdentifier, $expiresAt->getTimestamp()], JSON_THROW_ON_ERROR);
        $hashed         = \hash_hmac('sha256', $encodedData, $this->appSecret, true);

        return \base64_encode($hashed);
    }
}
