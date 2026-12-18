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

namespace SerendipityHQ\Bundle\UsersBundle\Manager;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationInterface;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Applies the transitions of the activation's state machine.
 *
 * It does not flush: whoever handles the input (a controller, a command) saves the user.
 */
final class ActivationManager
{
    public function __construct(
        private readonly WorkflowInterface $activation,
    ) {}

    public function canActivate(HasActivationInterface $user): bool
    {
        return $this->activation->can($user, Activation::TRANSITION_ACTIVATE);
    }

    public function activate(HasActivationInterface $user): void
    {
        $this->activation->apply($user, Activation::TRANSITION_ACTIVATE);
    }

    public function canDeactivate(HasActivationInterface $user): bool
    {
        return $this->activation->can($user, Activation::TRANSITION_DEACTIVATE);
    }

    public function deactivate(HasActivationInterface $user): void
    {
        $this->activation->apply($user, Activation::TRANSITION_DEACTIVATE);
    }
}
