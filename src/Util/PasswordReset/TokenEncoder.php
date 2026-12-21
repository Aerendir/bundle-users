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

/**
 * The format of a password reset token: the selector followed by the verifier.
 *
 * @psalm-api
 */
class TokenEncoder
{
    public function encode(PasswordResetTokenPublic $token): string
    {
        return $token->getSelector() . $token->getVerifier();
    }

    public function decode(string $token): PasswordResetTokenPublic
    {
        if (PasswordResetTokenPublic::SELECTOR_LENGTH + PasswordResetTokenPublic::VERIFIER_LENGTH !== \strlen($token)) {
            throw new PasswordResetTokenInvalid('The token of the password reset is malformed: its length is wrong.');
        }

        $selector = substr($token, 0, PasswordResetTokenPublic::SELECTOR_LENGTH);
        $verifier = substr($token, PasswordResetTokenPublic::SELECTOR_LENGTH);

        return new PasswordResetTokenPublic($selector, $verifier);
    }
}
