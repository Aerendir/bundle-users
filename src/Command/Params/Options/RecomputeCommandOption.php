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
 * Whether to recompute when each valid password expires, from the current `shq_users.password.max_age`.
 *
 * @psalm-api
 */
class RecomputeCommandOption
{
    public const NAME     = 'recompute';
    public const SHORTCUT = 'r';

    public function getValue(InputInterface $input): bool
    {
        return (bool) $input->getOption(self::NAME);
    }
}
