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
 * The locale of the email, passed to the event: a language, optionally with its region ("it", "pt_BR").
 *
 * @psalm-api
 */
class LocaleCommandOption
{
    public const NAME     = 'locale';
    public const SHORTCUT = 'l';
    public const DEFAULT  = 'en';

    public function getValue(InputInterface $input): string
    {
        $locale = $input->getOption(self::NAME);

        return $this->createValue($locale ?? self::DEFAULT);
    }

    private function createValue(mixed $locale): string
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($locale);
    }

    /**
     * @return \Closure(mixed): string
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $locale): string {
            if (false === is_string($locale) || 1 !== preg_match('/^[a-z]{2,3}(_[A-Z]{2})?$/', $locale)) {
                throw new InvalidOptionException('The locale must be a language, optionally with its region, as "it" or "pt_BR".');
            }

            return $locale;
        };
    }
}
