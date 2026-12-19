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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\UrlCommandOption;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class UrlCommandOptionTest extends TestCase
{
    public function testReturnsTheUrl(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute(['--' . UrlCommandOption::NAME => 'https://example.com/password/renew']);

        $this->assertSame('url: https://example.com/password/renew', trim($commandTester->getDisplay()));
    }

    public function testReturnsNullWithoutTheOption(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([]);

        $this->assertSame('url: none', trim($commandTester->getDisplay()));
    }

    public function testRefusesARelativeUrl(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidOptionException::class);
        $commandTester->execute(['--' . UrlCommandOption::NAME => '/password/renew']);
    }

    private function createCommand(): Command
    {
        return new class(new UrlCommandOption()) extends Command {
            public function __construct(
                private readonly UrlCommandOption $urlCommandOption,
            ) {
                parent::__construct('test:url');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addOption(UrlCommandOption::NAME, UrlCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $url = $this->urlCommandOption->getValueOrNull($input);
                $output->writeln('url: ' . ($url ?? 'none'));

                return self::SUCCESS;
            }
        };
    }
}
