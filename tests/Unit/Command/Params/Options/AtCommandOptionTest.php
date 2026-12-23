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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\AtCommandOption;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class AtCommandOptionTest extends TestCase
{
    public function testReturnsTheExpiry(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $before        = new \DateTimeImmutable('+7 days');
        $commandTester->execute(['--' . AtCommandOption::NAME => '+7 days']);
        $after = new \DateTimeImmutable('+7 days');

        $at = new \DateTimeImmutable(str_replace('at: ', '', trim($commandTester->getDisplay())));
        $this->assertGreaterThanOrEqual($before->getTimestamp(), $at->getTimestamp());
        $this->assertLessThanOrEqual($after->getTimestamp(), $at->getTimestamp());
    }

    public function testTakesADate(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute(['--' . AtCommandOption::NAME => '2099-01-31']);

        $this->assertSame('at: ' . (new \DateTimeImmutable('2099-01-31 00:00:00'))->format(\DateTimeInterface::ATOM), trim($commandTester->getDisplay()));
    }

    public function testReturnsNullWithoutTheOption(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([]);

        $this->assertSame('at: none', trim($commandTester->getDisplay()));
    }

    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideInvalidExpiry(): iterable
    {
        yield 'not a date' => ['soon'];
        yield 'in the past' => ['-7 days'];
        yield 'empty' => [' '];
    }

    /**
     * @dataProvider provideInvalidExpiry
     */
    #[DataProvider('provideInvalidExpiry')]
    public function testRefusesAnInvalidExpiry(string $at): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidOptionException::class);
        $commandTester->execute(['--' . AtCommandOption::NAME => $at]);
    }

    private function createCommand(): Command
    {
        return new class(new AtCommandOption()) extends Command {
            public function __construct(
                private readonly AtCommandOption $atCommandOption,
            ) {
                parent::__construct('test:at');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addOption(AtCommandOption::NAME, AtCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $at = $this->atCommandOption->getValueOrNull($input);
                $output->writeln('at: ' . ($at?->format(\DateTimeInterface::ATOM) ?? 'none'));

                return self::SUCCESS;
            }
        };
    }
}
