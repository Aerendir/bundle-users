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

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalRequestedEvent;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class UserPasswordRenewalCommandsTest extends KernelTestCase
{
    public function testExpireOutdatedExpiresOnlyTheOldPasswords(): void
    {
        $kernel = self::bootKernel();
        UserFactory::createOne(['email' => 'old@example.com', 'passwordChangedAt' => new \DateTimeImmutable('-91 days')]);
        UserFactory::createOne(['email' => 'fresh@example.com', 'passwordChangedAt' => new \DateTimeImmutable('-1 day')]);

        $events     = [];
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(PasswordRenewalRequestedEvent::class, static function (PasswordRenewalRequestedEvent $event) use (&$events): void {
            $events[] = $event;
        });

        $tester = new CommandTester((new Application($kernel))->find('shq:user:password:expire'));
        $tester->execute(['-g' => '+7 days']);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('1 users have to renew their password.', $tester->getDisplay());
        $this->assertSame(PasswordRenewal::PLACE_EXPIRED, $this->reload('old@example.com')->getPasswordRenewalState());
        $this->assertSame(PasswordRenewal::PLACE_VALID, $this->reload('fresh@example.com')->getPasswordRenewalState());
        // Without --notify, nobody is told.
        $this->assertSame([], $events);
    }

    public function testForceRenewalReachesEveryUserAndAsksTheAppToNotifyThem(): void
    {
        $kernel = self::bootKernel();
        UserFactory::createOne(['email' => 'one@example.com']);
        UserFactory::createOne(['email' => 'two@example.com']);

        $events     = [];
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(PasswordRenewalRequestedEvent::class, static function (PasswordRenewalRequestedEvent $event) use (&$events): void {
            $events[] = $event;
        });

        $tester = new CommandTester((new Application($kernel))->find('shq:user:password:force-renew'));
        $tester->execute(['-a' => true, '--locale' => 'it', '--url' => 'https://example.com/renew']);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('2 users have to renew their password.', $tester->getDisplay());
        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $this->reload('one@example.com')->getPasswordRenewalState());
        $this->assertCount(2, $events);
        $this->assertSame('it', $events[0]->getLocale());
        $this->assertSame('https://example.com/renew', $events[0]->getRenewalUrl());
        $this->assertSame(PasswordRenewal::PLACE_RENEWAL_FORCED, $events[0]->getUserWithPasswordRenewal()->getPasswordRenewalState());
    }

    private function reload(string $email): User
    {
        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->clear();
        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => $email]);
        $this->assertInstanceOf(User::class, $user);

        return $user;
    }
}
