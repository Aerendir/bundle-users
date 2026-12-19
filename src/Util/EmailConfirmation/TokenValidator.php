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
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;

/**
 * Checks that a token was created for the user, and that its signature matches its data and the current state of the
 * confirmation of the user.
 *
 * An app that needs more checks extends it or decorates it.
 *
 * @psalm-api
 */
class TokenValidator extends AbstractTokenSigner implements TokenValidatorInterface
{
    #[\Override]
    public function validate(HasEmailConfirmationInterface $user, EmailConfirmationTokenInterface $token): void
    {
        $unique = $this->readUnique($user);

        if ($unique !== $token->getUnique()) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation was not created for this user.');
        }

        $data      = $token->getData();
        $signature = $this->sign($data, $user);

        if (false === hash_equals($signature, $token->getSignature())) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }
    }
}
