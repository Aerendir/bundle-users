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

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;

/**
 * The state machine of a user's email: a new user has it unconfirmed, until it confirms it.
 *
 * The bundle only offers the state machine: the app decides when to apply its transitions.
 */
final class EmailConfirmation
{
    public const NAME               = 'shq_users_email_confirmation';
    public const PLACE_UNCONFIRMED  = 'unconfirmed';
    public const PLACE_CONFIRMED    = 'confirmed';
    public const TRANSITION_CONFIRM = 'confirm';

    /** The property of the user that holds its current place. */
    public const PROPERTY = 'emailConfirmationState';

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
            'supports'        => [HasEmailConfirmationInterface::class],
            'initial_marking' => self::PLACE_UNCONFIRMED,
            'places'          => [self::PLACE_UNCONFIRMED, self::PLACE_CONFIRMED],
            'transitions'     => [
                self::TRANSITION_CONFIRM => ['from' => self::PLACE_UNCONFIRMED, 'to' => self::PLACE_CONFIRMED],
            ],
        ];
    }
}
