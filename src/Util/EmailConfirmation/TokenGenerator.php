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
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Creates the token of an email confirmation, signed, and checks the signature of a decoded one.
 *
 * The token carries the unique of the user, the email being confirmed and its expiry; its signature also covers the state
 * of the confirmation, so it stops working once the email is confirmed. `TokenEncoder` turns it into a string.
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

    public function create(HasEmailConfirmationInterface $user, string $email, \DateTimeImmutable $expiresAt): EmailConfirmationToken
    {
        $unique    = $this->readUnique($user);
        $state     = $user->getEmailConfirmationState();
        $signature = $this->sign($unique, $email, $expiresAt, $state);

        return new EmailConfirmationToken($unique, $email, $expiresAt, $signature);
    }

    public function verify(EmailConfirmationToken $token, HasEmailConfirmationInterface $user): void
    {
        $state     = $user->getEmailConfirmationState();
        $signature = $this->sign($token->getUnique(), $token->getEmail(), $token->getExpiresAt(), $state);

        if (false === hash_equals($signature, $token->getSignature())) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }
    }

    private function sign(string $unique, string $email, \DateTimeImmutable $expiresAt, string $state): string
    {
        $json = json_encode([$unique, $email, $expiresAt->getTimestamp(), $state], JSON_THROW_ON_ERROR);
        $hmac = hash_hmac('sha256', $json, $this->appSecret, true);

        return rtrim(strtr(base64_encode($hmac), '+/', '-_'), '=');
    }

    private function readUnique(HasEmailConfirmationInterface $user): string
    {
        $value = $this->propertyAccessor->getValue($user, $this->userIdentifierProperty);

        if ( ! is_string($value) && ! $value instanceof \Stringable) {
            throw new \LogicException(sprintf('The property "%s" of the user must be a string or a Stringable.', $this->userIdentifierProperty));
        }

        return (string) $value;
    }
}
