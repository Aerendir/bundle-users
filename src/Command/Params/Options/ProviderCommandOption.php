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
 * The provider of "security.providers" whose users the command works on: needed only when there is more than one.
 *
 * @psalm-api
 */
class ProviderCommandOption
{
    public const NAME     = 'provider';
    public const SHORTCUT = 'p';

    public function getValueOrNull(InputInterface $input): ?string
    {
        $provider = $input->getOption(self::NAME);

        return null === $provider ? null : $this->createValue($provider);
    }

    private function createValue(mixed $provider): string
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($provider);
    }

    /**
     * @return \Closure(mixed): string
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $provider): string {
            if (false === is_string($provider) || '' === trim($provider)) {
                throw new InvalidOptionException('The provider must be the name of one of the "security.providers".');
            }

            return $provider;
        };
    }
}
