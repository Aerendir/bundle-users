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

use SerendipityHQ\Bundle\UsersBundle\Validator\RolesValidator;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputInterface;

/**
 * The roles to give to the user or to take from it.
 *
 * @psalm-api
 */
class RolesCommandArgument
{
    public const NAME = 'roles';

    /**
     * @return string[]
     */
    public function getValue(InputInterface $input): array
    {
        $roles = $input->getArgument(self::NAME);

        if (null === $roles || [] === $roles) {
            throw new MissingInputException('At least one role is required.');
        }

        return $this->createValue($roles);
    }

    /**
     * @return string[]
     */
    private function createValue(mixed $roles): array
    {
        $validationCallback = $this->getValidationCallback();

        return $validationCallback($roles);
    }

    /**
     * @return \Closure(mixed): string[]
     */
    private function getValidationCallback(): \Closure
    {
        return static function (mixed $roles): array {
            if (false === is_array($roles)) {
                throw new InvalidArgumentException('The roles must be a list of roles.');
            }

            $notStrings = array_filter($roles, static fn (mixed $role): bool => false === is_string($role));
            if ([] !== $notStrings) {
                throw new InvalidArgumentException('Every role must be a string.');
            }

            /** @var string[] $roles */
            $errors = RolesValidator::validate($roles);

            if ([] !== $errors) {
                throw new InvalidArgumentException(RolesValidator::formatErrors($errors));
            }

            return $roles;
        };
    }
}
