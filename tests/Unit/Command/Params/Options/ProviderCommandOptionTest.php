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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Command\Params\Options;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\ProviderCommandOption;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class ProviderCommandOptionTest extends TestCase
{
    public function testReturnsTheProvider(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute(['--' . ProviderCommandOption::NAME => 'admins']);

        $this->assertSame('provider: admins', trim($commandTester->getDisplay()));
    }

    public function testReturnsNullWithoutTheOption(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([]);

        $this->assertSame('provider: none', trim($commandTester->getDisplay()));
    }

    public function testRefusesAnEmptyProvider(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidOptionException::class);
        $commandTester->execute(['--' . ProviderCommandOption::NAME => ' ']);
    }

    private function createCommand(): Command
    {
        return new class(new ProviderCommandOption()) extends Command {
            public function __construct(
                private readonly ProviderCommandOption $providerCommandOption,
            ) {
                parent::__construct('test:providerCommandOption');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addOption(ProviderCommandOption::NAME, ProviderCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $provider = $this->providerCommandOption->getValueOrNull($input);
                $output->writeln('provider: ' . ($provider ?? 'none'));

                return self::SUCCESS;
            }
        };
    }
}
