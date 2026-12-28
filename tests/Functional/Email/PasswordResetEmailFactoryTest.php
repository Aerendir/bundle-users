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

use SerendipityHQ\Bundle\UsersBundle\Email\PasswordResetEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class PasswordResetEmailFactoryTest extends KernelTestCase
{
    public function testBuildsTheEmailInTheLocaleAskedWithoutSendingIt(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(PasswordResetEmailFactory::class);
        $this->assertInstanceOf(PasswordResetEmailFactory::class, $factory);

        $expiresAt = new \DateTimeImmutable('2026-12-21T18:00:00+00:00');
        $email     = $factory->create('test@example.com', 'https://example.com/reset?token=abc', $expiresAt, 'it');

        $this->assertSame('test@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Reimposta la tua password', $email->getSubject());
        $this->assertSame([], $email->getFrom());
        $this->assertSame('@SHQUsers/email/password_reset.txt.twig', $email->getTextTemplate());
        $this->assertNull($email->getHtmlTemplate());

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);
        (new BodyRenderer($twig))->render($email);

        $this->assertStringContainsString('Imposta una nuova password aprendo questo link', (string) $email->getTextBody());
        $this->assertStringContainsString('https://example.com/reset?token=abc', (string) $email->getTextBody());
        $this->assertStringContainsString('2026-12-21T18:00:00+00:00', (string) $email->getTextBody());
    }

    public function testNamesItsNotificationWhenThereIsOne(): void
    {
        $factory      = new PasswordResetEmailFactory(null, 'template.txt.twig', null);
        $notification = $this->createStub(NotificationInterface::class);
        $notification->method('getId')->willReturn(42);

        $named   = $factory->create('test@example.com', 'https://example.com', new \DateTimeImmutable(), notification: $notification);
        $unnamed = $factory->create('test@example.com', 'https://example.com', new \DateTimeImmutable());

        $this->assertSame('42', $named->getHeaders()->get(NotificationInterface::EMAIL_HEADER)?->getBodyAsString());
        $this->assertNull($unnamed->getHeaders()->get(NotificationInterface::EMAIL_HEADER));
    }

    public function testRefusesAnEmailWithoutTemplates(): void
    {
        $this->expectException(\LogicException::class);
        (new PasswordResetEmailFactory(null, null, null))->create('test@example.com', 'https://example.com', new \DateTimeImmutable());
    }
}
