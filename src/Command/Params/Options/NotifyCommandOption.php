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

namespace SerendipityHQ\Bundle\UsersBundle\Command\Params\Options;

use Symfony\Component\Console\Input\InputInterface;

/**
 * Whether to dispatch PasswordRenewalRequestedEvent for each user: the app sends the email.
 *
 * @psalm-api
 */
class NotifyCommandOption
{
    public const NAME     = 'notify';
    public const SHORTCUT = 'a';

    public function getValue(InputInterface $input): bool
    {
        return (bool) $input->getOption(self::NAME);
    }
}
