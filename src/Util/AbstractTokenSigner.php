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

namespace SerendipityHQ\Bundle\UsersBundle\Util;

use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * What the generators and the validators of every token share: reading the unique of the user, and signing data with the
 * secret of the app.
 *
 * Each flow signs with a secret of its own, derived from the one of the app and from the purpose of the flow, so that a
 * signature made for a flow is never valid in another.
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
     * What the signatures are for, as "email_confirmation": it separates the signatures of a flow from those of the others.
     */
    abstract protected function getPurpose(): string;

    /**
     * @param array<array-key, mixed> $data
     *
     * @return string The signature, raw
     */
    protected function hmac(array $data): string
    {
        $purpose = $this->getPurpose();
        $secret  = hash_hmac('sha256', $purpose, $this->appSecret, true);
        $json    = json_encode($data, JSON_THROW_ON_ERROR);

        return hash_hmac('sha256', $json, $secret, true);
    }

    protected function readUnique(object $user): string
    {
        $value = $this->propertyAccessor->getValue($user, $this->userIdentifierProperty);

        if ( ! is_string($value) && ! $value instanceof \Stringable) {
            throw new \LogicException(sprintf('The property "%s" of the user must be a string or a Stringable.', $this->userIdentifierProperty));
        }

        return (string) $value;
    }
}
