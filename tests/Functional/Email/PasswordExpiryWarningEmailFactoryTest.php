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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Email;

use SerendipityHQ\Bundle\UsersBundle\Email\PasswordExpiryWarningEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\Notification;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class PasswordExpiryWarningEmailFactoryTest extends KernelTestCase
{
    public function testBuildsTheEmailThatSaysWhenAndWhereAndNamesItsNotification(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(PasswordExpiryWarningEmailFactory::class);
        $this->assertInstanceOf(PasswordExpiryWarningEmailFactory::class, $factory);
        $user = new User();
        $user->setPasswordExpiresAt(new \DateTimeImmutable('2027-01-05 10:00:00'));
        $notification = $this->createStub(NotificationInterface::class);
        $notification->method('getId')->willReturn(42);

        $email = $factory->create($user, $notification, 'test@example.com', 'en', 'https://example.com/renew');

        $this->assertSame('test@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Your password is about to expire', $email->getSubject());
        $this->assertSame('42', $email->getHeaders()->get(NotificationInterface::EMAIL_HEADER)?->getBodyAsString());
        $this->assertSame([], $email->getFrom());

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);
        (new BodyRenderer($twig))->render($email);

        $body = (string) $email->getTextBody();
        $this->assertStringContainsString('Your password expires on 2027-01-05', $body);
        $this->assertStringContainsString('https://example.com/renew', $body);
    }

    public function testNamesNoNotificationNotSavedYet(): void
    {
        $email = (new PasswordExpiryWarningEmailFactory(null, 'template.txt.twig', null))->create(new User(), new Notification(), 'test@example.com');

        $this->assertNull($email->getHeaders()->get(NotificationInterface::EMAIL_HEADER));
    }

    public function testRefusesAnEmailWithoutTemplates(): void
    {
        $this->expectException(\LogicException::class);
        (new PasswordExpiryWarningEmailFactory(null, null, null))->create(new User(), new Notification(), 'test@example.com');
    }
}
