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
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;

/**
 * Checks that the token of a link is the one stored: same selector, and a verifier whose hash is the stored one.
 *
 * An app that needs more checks extends it or decorates it.
 *
 * @psalm-api
 */
class TokenValidator extends AbstractTokenSigner implements TokenValidatorInterface
{
    #[\Override]
    public function validate(PasswordResetTokenInterface $resetToken, PasswordResetTokenPublic $token): void
    {
        if (false === \hash_equals($resetToken->getSelector(), $token->getSelector())) {
            throw new PasswordResetTokenInvalid('The selector of the password reset token is not the one of the stored token.');
        }

        $user      = $resetToken->getUser();
        $expiresAt = $resetToken->getExpiresAt();
        $hash      = $this->hash($user, $expiresAt, $token->getVerifier());

        if (false === \hash_equals($resetToken->getHashedToken(), $hash)) {
            throw new PasswordResetTokenInvalid('The verifier of the password reset token does not match the stored hash.');
        }
    }
}
