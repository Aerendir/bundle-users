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

namespace SerendipityHQ\Bundle\UsersBundle\Workflow;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationInterface;

/**
 * The state machine of a user's activation: an active user can log in, a deactivated one cannot.
 *
 * The bundle only offers the state machine: the app decides when to apply its transitions.
 */
final class Activation
{
    public const NAME                  = 'shq_users_activation';
    public const PLACE_ACTIVE          = 'active';
    public const PLACE_DEACTIVATED     = 'deactivated';
    public const TRANSITION_ACTIVATE   = 'activate';
    public const TRANSITION_DEACTIVATE = 'deactivate';

    /** The property of the user that holds its current place. */
    public const PROPERTY = 'activationState';

    /**
     * @return array<string, mixed>
     */
    public static function definition(): array
    {
        return [
            'type'          => 'state_machine',
            'marking_store' => [
                'type'     => 'method',
                'property' => self::PROPERTY,
            ],
            'supports'        => [HasActivationInterface::class],
            'initial_marking' => self::PLACE_ACTIVE,
            'places'          => [self::PLACE_ACTIVE, self::PLACE_DEACTIVATED],
            'transitions'     => [
                self::TRANSITION_ACTIVATE   => ['from' => self::PLACE_DEACTIVATED, 'to' => self::PLACE_ACTIVE],
                self::TRANSITION_DEACTIVATE => ['from' => self::PLACE_ACTIVE, 'to' => self::PLACE_DEACTIVATED],
            ],
        ];
    }
}
