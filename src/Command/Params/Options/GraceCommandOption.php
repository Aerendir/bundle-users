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

use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;

/**
 * How long the users can still log in, as a relative date format ("+7 days").
 *
 * @psalm-api
 */
class GraceCommandOption
{
    public const NAME     = 'grace';
    public const SHORTCUT = 'g';

    public function getValueOrNull(InputInterface $input): ?string
    {
        $grace = $input->getOption(self::NAME);

        return null === $grace ? null : $this->createValue($grace);
    }

    private function createValue(mixed $grace): string
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($grace);
    }

    /**
     * @return \Closure(mixed): string
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $grace): string {
            if (false === is_string($grace) || '' === trim($grace)) {
                throw new InvalidOptionException('The grace must be a relative date format, as "+7 days".');
            }

            $until = strtotime($grace);

            if (false === $until || $until <= time()) {
                throw new InvalidOptionException('The grace must be a relative date format in the future, as "+7 days".');
            }

            return $grace;
        };
    }
}
