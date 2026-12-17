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
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;

/**
 * Implements HasActivationInterface: a new user is active.
 */
trait HasActivationTrait
{
    #[ORM\Column(type: Types::STRING, length: 20)]
    private string $activationState = Activation::PLACE_ACTIVE;

    public function getActivationState(): string
    {
        return $this->activationState;
    }

    /**
     * @param array<array-key, mixed> $context
     */
    public function setActivationState(string $activationState, array $context = []): void
    {
        $this->activationState = $activationState;
    }

    public function isActive(): bool
    {
        return Activation::PLACE_ACTIVE === $this->activationState;
    }
}
