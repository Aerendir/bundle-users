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
 * The page of the app where the password is renewed, passed to the event.
 *
 * @psalm-api
 */
class UrlCommandOption
{
    public const NAME     = 'url';
    public const SHORTCUT = 'u';

    public function getValueOrNull(InputInterface $input): ?string
    {
        $url = $input->getOption(self::NAME);

        return null === $url ? null : $this->createValue($url);
    }

    private function createValue(mixed $url): string
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($url);
    }

    /**
     * @return \Closure(mixed): string
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $url): string {
            if (false === is_string($url) || false === filter_var($url, FILTER_VALIDATE_URL)) {
                throw new InvalidOptionException('The url must be an absolute URL, as "https://example.com/password/renew".');
            }

            return $url;
        };
    }
}
