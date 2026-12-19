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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Arguments\UniqueCommandArgument;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Exception\MissingInputException;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class UniqueCommandArgumentTest extends TestCase
{
    public function testReturnsTheValue(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([UniqueCommandArgument::NAME => 'jane@example.com']);

        $this->assertSame('unique: jane@example.com', trim($commandTester->getDisplay()));
    }

    public function testRefusesAMissingValue(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(MissingInputException::class);
        $commandTester->execute([]);
    }

    public function testRefusesAnEmptyValue(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidArgumentException::class);
        $commandTester->execute([UniqueCommandArgument::NAME => ' ']);
    }

    private function createCommand(): Command
    {
        return new class(new UniqueCommandArgument()) extends Command {
            public function __construct(
                private readonly UniqueCommandArgument $uniqueCommandArgument,
            ) {
                parent::__construct('test:uniqueCommandArgument');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addArgument(UniqueCommandArgument::NAME, InputArgument::OPTIONAL);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $value = $this->uniqueCommandArgument->getValue($input);
                $output->writeln('unique: ' . $value);

                return self::SUCCESS;
            }
        };
    }
}
