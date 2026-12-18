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

namespace SerendipityHQ\Bundle\UsersBundle\Model\Property;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;

/**
 * Implements HasPasswordRenewalInterface: a new user has a valid password.
 */
trait HasPasswordRenewalTrait
{
    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $passwordRenewalState = PasswordRenewal::PLACE_VALID;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $passwordChangedAt = null;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $passwordRenewalDeadline = null;

    public function getPasswordRenewalState(): string
    {
        return $this->passwordRenewalState;
    }

    /**
     * @param array<array-key, mixed> $context
     */
    public function setPasswordRenewalState(string $passwordRenewalState, array $context = []): void
    {
        $this->passwordRenewalState = $passwordRenewalState;
    }

    public function getPasswordChangedAt(): ?\DateTimeImmutable
    {
        return $this->passwordChangedAt;
    }

    public function setPasswordChangedAt(\DateTimeImmutable $passwordChangedAt): void
    {
        $this->passwordChangedAt = $passwordChangedAt;
    }

    public function getPasswordRenewalDeadline(): ?\DateTimeImmutable
    {
        return $this->passwordRenewalDeadline;
    }

    public function setPasswordRenewalDeadline(?\DateTimeImmutable $passwordRenewalDeadline): void
    {
        $this->passwordRenewalDeadline = $passwordRenewalDeadline;
    }

    public function isPasswordRenewalRequired(): bool
    {
        return PasswordRenewal::PLACE_VALID !== $this->passwordRenewalState;
    }
}
