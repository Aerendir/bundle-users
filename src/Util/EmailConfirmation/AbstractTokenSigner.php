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

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * What the generator and the validator share: reading the unique of the user, and signing the data of a token.
 *
 * The signature covers the data of the token and the state of the confirmation of the user, so a token stops working
 * once the email is confirmed.
 *
 * @psalm-api
 */
abstract class AbstractTokenSigner
{
    public function __construct(
        protected readonly string $appSecret,
        protected readonly PropertyAccessorInterface $propertyAccessor,
        protected readonly string $userIdentifierProperty,
    ) {}

    /**
     * @param array<string, mixed> $data
     *
     * @return string The signature, raw
     */
    protected function sign(array $data, HasEmailConfirmationInterface $user): string
    {
        $state = $user->getEmailConfirmationState();
        $json  = json_encode([$data, $state], JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $json, $this->appSecret, true);
    }

    protected function readUnique(HasEmailConfirmationInterface $user): string
    {
        $value = $this->propertyAccessor->getValue($user, $this->userIdentifierProperty);

        if ( ! is_string($value) && ! $value instanceof \Stringable) {
            throw new \LogicException(sprintf('The property "%s" of the user must be a string or a Stringable.', $this->userIdentifierProperty));
        }

        return (string) $value;
    }
}
