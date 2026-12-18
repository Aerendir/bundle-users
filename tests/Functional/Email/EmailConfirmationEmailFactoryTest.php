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

use SerendipityHQ\Bundle\UsersBundle\Email\EmailConfirmationEmailFactory;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class EmailConfirmationEmailFactoryTest extends KernelTestCase
{
    public function testBuildsTheEmailInTheLocaleAskedWithoutSendingIt(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(EmailConfirmationEmailFactory::class);
        $this->assertInstanceOf(EmailConfirmationEmailFactory::class, $factory);

        $email = $factory->create('test@example.com', 'https://example.com/confirm?token=abc', 'it');

        $this->assertSame('test@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Conferma la tua email', $email->getSubject());
        $this->assertSame([], $email->getFrom());
        $this->assertSame('@SHQUsers/email/email_confirmation.txt.twig', $email->getTextTemplate());
        $this->assertNull($email->getHtmlTemplate());

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);
        (new BodyRenderer($twig))->render($email);

        $this->assertStringContainsString('Conferma la tua email aprendo questo link', (string) $email->getTextBody());
        $this->assertStringContainsString('https://example.com/confirm?token=abc', (string) $email->getTextBody());
    }

    public function testRefusesAnEmailWithoutTemplates(): void
    {
        $this->expectException(\LogicException::class);
        (new EmailConfirmationEmailFactory(null, null, null))->create('test@example.com', 'https://example.com');
    }
}
