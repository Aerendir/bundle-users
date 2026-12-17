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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Command;

use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class UserDeactivateCommandTest extends KernelTestCase
{
    public function testUserDeactivate(): void
    {
        $kernel = self::bootKernel();

        UserFactory::createOne(['email' => 'test@example.com', 'activationState' => Activation::PLACE_ACTIVE]);

        $application   = new Application($kernel);
        $command       = $application->find('shq:user:deactivate');
        $commandTester = new CommandTester($command);
        $commandTester->execute(['unique' => 'test@example.com']);

        $commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User test@example.com deactivated.', $commandTester->getDisplay());

        // Refresh from DB
        $container     = self::getContainer();
        $entityManager = $container->get('doctrine.orm.default_entity_manager');
        $entityManager->clear();
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => 'test@example.com']);

        $this->assertFalse($user->isActive());
    }

    public function testUserAlreadyDeactivated(): void
    {
        $kernel = self::bootKernel();
        UserFactory::createOne(['email' => 'test@example.com', 'activationState' => Activation::PLACE_DEACTIVATED]);

        $commandTester = new CommandTester((new Application($kernel))->find('shq:user:deactivate'));
        $commandTester->execute(['unique' => 'test@example.com']);

        $commandTester->assertCommandIsSuccessful();
        $this->assertStringContainsString('User test@example.com is already deactivated.', $commandTester->getDisplay());
    }
}
