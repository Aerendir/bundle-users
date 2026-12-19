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
use SerendipityHQ\Bundle\UsersBundle\Command\Params\Options\LocaleCommandOption;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\InvalidOptionException;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Tester\CommandTester;

final class LocaleCommandOptionTest extends TestCase
{
    /**
     * @return iterable<string, array{0: string}>
     */
    public static function provideValidLocale(): iterable
    {
        yield 'a language' => ['it'];
        yield 'a language and its region' => ['pt_BR'];
    }

    /**
     * @dataProvider provideValidLocale
     */
    #[DataProvider('provideValidLocale')]
    public function testReturnsTheLocale(string $locale): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute(['--' . LocaleCommandOption::NAME => $locale]);

        $this->assertSame('locale: ' . $locale, trim($commandTester->getDisplay()));
    }

    public function testDefaultsToEnglish(): void
    {
        $commandTester = new CommandTester($this->createCommand());
        $commandTester->execute([]);

        $this->assertSame('locale: en', trim($commandTester->getDisplay()));
    }

    public function testRefusesAnInvalidLocale(): void
    {
        $commandTester = new CommandTester($this->createCommand());

        $this->expectException(InvalidOptionException::class);
        $commandTester->execute(['--' . LocaleCommandOption::NAME => 'Italian']);
    }

    private function createCommand(): Command
    {
        return new class(new LocaleCommandOption()) extends Command {
            public function __construct(
                private readonly LocaleCommandOption $localeCommandOption,
            ) {
                parent::__construct('test:locale');
            }

            #[\Override]
            protected function configure(): void
            {
                $this->addOption(LocaleCommandOption::NAME, LocaleCommandOption::SHORTCUT, InputOption::VALUE_REQUIRED, '', LocaleCommandOption::DEFAULT);
            }

            #[\Override]
            protected function execute(InputInterface $input, OutputInterface $output): int
            {
                $locale = $this->localeCommandOption->getValue($input);
                $output->writeln('locale: ' . $locale);

                return self::SUCCESS;
            }
        };
    }
}
