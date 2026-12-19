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

namespace SerendipityHQ\Bundle\UsersBundle\Command\Params\Arguments;

use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputInterface;

/**
 * The value of the unique field of the user: its email, its username, or whatever the provider uses.
 *
 * @psalm-api
 */
class UniqueCommandArgument
{
    public const NAME = 'unique';

    public function getValue(InputInterface $input): string
    {
        $value = $input->getArgument(self::NAME);

        if (null === $value) {
            throw new MissingInputException('The unique of the user is required.');
        }

        return $this->createValue($value);
    }

    private function createValue(mixed $value): string
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($value);
    }

    /**
     * @return \Closure(mixed): string
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $value): string {
            if (false === is_string($value) || '' === trim($value)) {
                throw new InvalidArgumentException('The unique of the user must be a string.');
            }

            return $value;
        };
    }
}
