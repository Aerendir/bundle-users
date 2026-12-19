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

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use SerendipityHQ\Bundle\UsersBundle\Util\AbstractTokenSigner as BaseTokenSigner;

/**
 * What the generator and the validator of the email confirmation share: what the signature covers.
 *
 * The signature covers the data of the token and the state of the confirmation of the user, so a token stops working
 * once the email is confirmed.
 *
 * @psalm-api
 */
abstract class AbstractTokenSigner extends BaseTokenSigner
{
    public const PURPOSE = 'email_confirmation';

    #[\Override]
    protected function getPurpose(): string
    {
        return self::PURPOSE;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return string The signature, raw
     */
    protected function sign(array $data, HasEmailConfirmationInterface $user): string
    {
        $state = $user->getEmailConfirmationState();

        return $this->hmac([$data, $state]);
    }
}
