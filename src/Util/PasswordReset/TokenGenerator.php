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

use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use Symfony\Component\String\ByteString;

/**
 * Creates a password reset token: a random selector and verifier, the hash of the verifier kept in the stored token.
 *
 * @author Jesse Rushlow <jr@rushlow.dev>
 * @author Ryan Weaver   <ryan@symfonycasts.com>
 * @author Adamo Crespi <aerendir@serendipityhq.com>
 *
 * @psalm-api
 */
class TokenGenerator extends AbstractTokenSigner implements TokenGeneratorInterface
{
    #[\Override]
    public function create(PasswordResetTokenInterface $resetToken, \DateTimeImmutable $expiresAt): PasswordResetTokenPublic
    {
        $selector = ByteString::fromRandom(PasswordResetTokenPublic::SELECTOR_LENGTH)->toString();
        $verifier = ByteString::fromRandom(PasswordResetTokenPublic::VERIFIER_LENGTH)->toString();
        $user     = $resetToken->getUser();
        $hash     = $this->hash($user, $expiresAt, $verifier);

        $resetToken->activate($expiresAt, $selector, $hash);

        return new PasswordResetTokenPublic($selector, $verifier);
    }
}
