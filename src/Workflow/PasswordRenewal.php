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

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;

/**
 * The state machine of a user's password: valid, expired because too old, or to renew because the renewal was forced.
 *
 * The bundle only offers the state machine: the app decides when to apply its transitions.
 */
final class PasswordRenewal
{
    public const NAME                     = 'shq_users_password_renewal';
    public const PLACE_VALID              = 'valid';
    public const PLACE_EXPIRED            = 'expired';
    public const PLACE_RENEWAL_FORCED     = 'renewal_forced';
    public const TRANSITION_EXPIRE        = 'expire';
    public const TRANSITION_FORCE_RENEWAL = 'force_renewal';
    public const TRANSITION_RENEW         = 'renew';

    /** The property of the user that holds its current place. */
    public const PROPERTY = 'passwordRenewalState';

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
            'supports'        => [HasPasswordRenewalInterface::class],
            'initial_marking' => self::PLACE_VALID,
            'places'          => [self::PLACE_VALID, self::PLACE_EXPIRED, self::PLACE_RENEWAL_FORCED],
            'transitions'     => [
                self::TRANSITION_EXPIRE        => ['from' => self::PLACE_VALID, 'to' => self::PLACE_EXPIRED],
                self::TRANSITION_FORCE_RENEWAL => ['from' => [self::PLACE_VALID, self::PLACE_EXPIRED], 'to' => self::PLACE_RENEWAL_FORCED],
                self::TRANSITION_RENEW         => ['from' => [self::PLACE_EXPIRED, self::PLACE_RENEWAL_FORCED], 'to' => self::PLACE_VALID],
            ],
        ];
    }
}
