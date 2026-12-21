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

use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

/**
 * Creates the token of an email confirmation, signed.
 *
 * An app that puts more data in the token extends it and adds them in `createData()`.
 *
 * @psalm-api
 */
class TokenGenerator extends AbstractTokenSigner implements TokenGeneratorInterface
{
    /**
     * @param class-string<EmailConfirmationTokenInterface> $tokenClass The class of the tokens it creates
     */
    public function __construct(
        string $appSecret,
        PropertyAccessorInterface $propertyAccessor,
        string $userIdentifierProperty,
        protected readonly string $tokenClass,
    ) {
        parent::__construct($appSecret, $propertyAccessor, $userIdentifierProperty);
    }

    #[\Override]
    public function create(HasEmailConfirmationInterface $user, string $email, \DateTimeImmutable $expiresAt): EmailConfirmationTokenInterface
    {
        $data      = $this->createData($user, $email, $expiresAt);
        $signature = $this->sign($data, $user);

        return $this->tokenClass::fromData($data, $signature);
    }

    /**
     * @return array<string, mixed>
     */
    protected function createData(HasEmailConfirmationInterface $user, string $email, \DateTimeImmutable $expiresAt): array
    {
        $unique = $this->readUnique($user);

        return [
            EmailConfirmationTokenInterface::DATA_UNIQUE     => $unique,
            EmailConfirmationTokenInterface::DATA_EMAIL      => $email,
            EmailConfirmationTokenInterface::DATA_EXPIRES_AT => $expiresAt->getTimestamp(),
        ];
    }
}
