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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\NotifyCommandOption;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class NotifyCommandOptionTest extends TestCase
{
    public function testIsTrueWithTheOption(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute(['--' . NotifyCommandOption::NAME => true]);

        $this->assertSame('notify: yes', trim($commandTester->getDisplay()));
    }

    public function testIsFalseWithoutTheOption(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([]);

        $this->assertSame('notify: no', trim($commandTester->getDisplay()));
    }

    private function createCommand(): Command
    {
        return new class(new NotifyCommandOption()) extends Command {
            public function __construct(
                private readonly NotifyCommandOption $notifyCommandOption,
            ) {
                parent::__construct('test:notify');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addOption(NotifyCommandOption::NAME, NotifyCommandOption::SHORTCUT, InputOption::VALUE_NONE);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $notify = $this->notifyCommandOption->getValue($input);
                $output->writeln('notify: ' . ($notify ? 'yes' : 'no'));

                return self::SUCCESS;
            }
        };
    }
}
