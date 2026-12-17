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

/**
 * A user whose activation is tracked by the state machine `shq_users_activation`.
 *
 * Change the state through the state machine, never by setting it: the setter is for its marking store.
 */
interface HasActivationInterface
{
    public function getActivationState(): string;

    /**
     * @param array<array-key, mixed> $context
     */
    public function setActivationState(string $activationState, array $context = []): void;

    public function isActive(): bool;
}
