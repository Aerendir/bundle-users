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

use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;

/**
 * The part of a password reset token that travels in the link: the selector, which finds the stored token, and the
 * verifier, whose hash the stored token keeps. `TokenEncoder` turns it into a string and back.
 *
 * It cannot exist when it is not formally correct.
 *
 * @see https://paragonie.com/blog/2017/02/split-tokens-token-based-authentication-protocols-without-side-channels
 */
final class PasswordResetTokenPublic
{
    public const SELECTOR_LENGTH = 20;
    public const VERIFIER_LENGTH = 20;

    public function __construct(
        private readonly string $selector,
        private readonly string $verifier,
    ) {
        if (self::SELECTOR_LENGTH !== \strlen($this->selector) || self::VERIFIER_LENGTH !== \strlen($this->verifier)) {
            throw new PasswordResetTokenInvalid('The selector or the verifier of the password reset token has the wrong length.');
        }
    }

    public function getSelector(): string
    {
        return $this->selector;
    }

    public function getVerifier(): string
    {
        return $this->verifier;
    }
}
