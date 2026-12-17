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
use SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation;

/**
 * Implements HasEmailConfirmationInterface: a new user has its email unconfirmed.
 */
trait HasEmailConfirmationTrait
{
    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $emailConfirmationState = EmailConfirmation::PLACE_UNCONFIRMED;

    public function getEmailConfirmationState(): string
    {
        return $this->emailConfirmationState;
    }

    /**
     * @param array<array-key, mixed> $context
     */
    public function setEmailConfirmationState(string $emailConfirmationState, array $context = []): void
    {
        $this->emailConfirmationState = $emailConfirmationState;
    }

    public function isEmailConfirmed(): bool
    {
        return EmailConfirmation::PLACE_CONFIRMED === $this->emailConfirmationState;
    }
}
