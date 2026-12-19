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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Command\Params\Arguments;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Arguments\RolesCommandArgument;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class RolesCommandArgumentTest extends TestCase
{
    public function testReturnsTheRoles(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([RolesCommandArgument::NAME => ['ROLE_ADMIN', 'ROLE_EDITOR']]);

        $this->assertSame('roles: ROLE_ADMIN, ROLE_EDITOR', trim($commandTester->getDisplay()));
    }

    public function testRefusesNoRoles(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(MissingInputException::class);
        $commandTester->execute([]);
    }

    public function testRefusesAnInvalidRole(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidArgumentException::class);
        $commandTester->execute([RolesCommandArgument::NAME => ['admin']]);
    }

    private function createCommand(): Command
    {
        return new class(new RolesCommandArgument()) extends Command {
            public function __construct(
                private readonly RolesCommandArgument $rolesCommandArgument,
            ) {
                parent::__construct('test:rolesCommandArgument');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addArgument(RolesCommandArgument::NAME, InputArgument::OPTIONAL | InputArgument::IS_ARRAY);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $roles = $this->rolesCommandArgument->getValue($input);
                $output->writeln('roles: ' . implode(', ', $roles));

                return self::SUCCESS;
            }
        };
    }
}
