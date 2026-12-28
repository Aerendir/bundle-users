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
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordExpiryWarningEvent;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\Notification;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class UserPasswordWarnCommandTest extends KernelTestCase
{
    public function testWarnsOnceTheUsersWhosePasswordIsAboutToExpire(): void
    {
        $kernel = self::bootKernel();
        UserFactory::createOne(['email' => 'soon@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('+7 days')]);
        UserFactory::createOne(['email' => 'later@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('+30 days')]);
        UserFactory::createOne(['email' => 'gone@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('-1 day')]);
        UserFactory::createOne(['email' => 'forced@example.com', 'passwordRenewalState' => PasswordRenewal::PLACE_RENEWAL_FORCED, 'passwordExpiresAt' => new \DateTimeImmutable('+30 days')]);
        UserFactory::createOne(['email' => 'never@example.com']);

        $events = $this->listenToTheWarnings();
        $tester = new CommandTester((new Application($kernel))->find('shq:user:password:warn'));
        $tester->execute(['--locale' => 'it', '--url' => 'https://example.com/renew']);

        $tester->assertCommandIsSuccessful();
        $this->assertStringContainsString('2 users were warned', $tester->getDisplay());
        $warned = array_map(static fn (PasswordExpiryWarningEvent $event): string => $event->getUserWithPasswordRenewal()->getUserIdentifier(), $events->getArrayCopy());
        sort($warned);
        $this->assertSame(['forced@example.com', 'soon@example.com'], $warned);
        $first = $events[0];
        $this->assertInstanceOf(PasswordExpiryWarningEvent::class, $first);
        $this->assertSame('it', $first->getLocale());
        $this->assertSame('https://example.com/renew', $first->getRenewalUrl());
        $this->assertNotNull($first->getNotification()->getId());
        $this->assertCount(2, $this->notifications());

        $tester->execute([]);

        $this->assertStringContainsString('0 users were warned', $tester->getDisplay());
        $this->assertCount(2, $this->notifications());
    }

    public function testAnInterruptionCostsAtMostTheWarningOfTheUserAtHand(): void
    {
        $kernel = self::bootKernel();
        foreach (['one', 'two', 'three'] as $name) {
            UserFactory::createOne(['email' => $name . '@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('+7 days')]);
        }

        $events     = $this->listenToTheWarnings();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(PasswordExpiryWarningEvent::class, static function () use ($events): void {
            if (2 === $events->count()) {
                throw new \RuntimeException('Interrupted.');
            }
        });
        $command = (new Application($kernel))->find('shq:user:password:warn');
        $tester  = new CommandTester($command);

        try {
            $tester->execute([]);
            $this->fail('The command has to stop.');
        } catch (\RuntimeException $runtimeException) {
            $this->assertSame('Interrupted.', $runtimeException->getMessage());
        }

        $this->assertCount(2, $this->notifications());

        $tester->execute([]);

        $this->assertStringContainsString('1 users were warned', $tester->getDisplay());
        $this->assertCount(3, $this->notifications());
        $warned = array_map(static fn (PasswordExpiryWarningEvent $event): string => $event->getUserWithPasswordRenewal()->getUserIdentifier(), $events->getArrayCopy());
        sort($warned);
        $this->assertSame(['one@example.com', 'three@example.com', 'two@example.com'], $warned);
    }

    public function testWarnsAgainWhenTheExpiryMoved(): void
    {
        $kernel = self::bootKernel();
        UserFactory::createOne(['email' => 'soon@example.com', 'passwordExpiresAt' => new \DateTimeImmutable('+7 days')]);
        $tester = new CommandTester((new Application($kernel))->find('shq:user:password:warn'));
        $tester->execute([]);

        // The command cleared the entity manager: the user is read again to change it.
        $user = $this->entityManager()->getRepository(User::class)->findOneBy(['email' => 'soon@example.com']);
        $this->assertInstanceOf(User::class, $user);
        $user->setPasswordExpiresAt(new \DateTimeImmutable('+8 days'));
        $this->entityManager()->flush();
        $tester->execute([]);

        $this->assertStringContainsString('1 users were warned', $tester->getDisplay());
        $this->assertCount(2, $this->notifications());
    }

    /**
     * @return \ArrayObject<int, PasswordExpiryWarningEvent>
     */
    private function listenToTheWarnings(): \ArrayObject
    {
        /** @var \ArrayObject<int, PasswordExpiryWarningEvent> $events */
        $events     = new \ArrayObject();
        $dispatcher = self::getContainer()->get('event_dispatcher');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);
        $dispatcher->addListener(PasswordExpiryWarningEvent::class, static function (PasswordExpiryWarningEvent $event) use ($events): void {
            $events->append($event);
        });

        return $events;
    }

    /**
     * @return list<Notification>
     */
    private function notifications(): array
    {
        $entityManager = $this->entityManager();
        $entityManager->clear();

        $notifications = $entityManager->getRepository(Notification::class)->findBy(['type' => NotificationTypeEnum::PasswordExpiryWarning]);

        return $notifications;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get('doctrine.orm.default_entity_manager');
        $this->assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
    }
}
