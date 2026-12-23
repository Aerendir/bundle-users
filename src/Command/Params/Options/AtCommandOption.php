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
 * When the passwords expire, as a date ("2027-01-31") or a relative date format ("+7 days"), not in the past.
 *
 * @psalm-api
 */
class AtCommandOption
{
    public const NAME     = 'at';
    public const SHORTCUT = 't';

    public function getValueOrNull(InputInterface $input): ?\DateTimeImmutable
    {
        $at = $input->getOption(self::NAME);

        return null === $at ? null : $this->createValue($at);
    }

    private function createValue(mixed $at): \DateTimeImmutable
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($at);
    }

    /**
     * @return \Closure(mixed): \DateTimeImmutable
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $at): \DateTimeImmutable {
            if (false === is_string($at) || '' === trim($at)) {
                throw new InvalidOptionException('The expiry must be a date or a relative date format, as "+7 days".');
            }

            $timestamp = strtotime($at);

            if (false === $timestamp || $timestamp < time()) {
                throw new InvalidOptionException('The expiry must be a date or a relative date format not in the past, as "+7 days".');
            }

            return new \DateTimeImmutable($at);
        };
    }
}
