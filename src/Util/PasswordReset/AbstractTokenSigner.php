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

use SerendipityHQ\Bundle\UsersBundle\Util\AbstractTokenSigner as BaseTokenSigner;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * What the generator and the validator of the password reset share: the hash the stored token keeps.
 *
 * The hash covers the verifier, the unique of the user and the expiry, so the stored token is useless without the link.
 *
 * @psalm-api
 */
abstract class AbstractTokenSigner extends BaseTokenSigner
{
    public const PURPOSE = 'password_reset';

    #[\Override]
    protected function getPurpose(): string
    {
        return self::PURPOSE;
    }

    protected function hash(UserInterface $user, \DateTimeInterface $expiresAt, string $verifier): string
    {
        $unique    = $this->readUnique($user);
        $signature = $this->hmac([$verifier, $unique, $expiresAt->getTimestamp()]);

        return base64_encode($signature);
    }
}
