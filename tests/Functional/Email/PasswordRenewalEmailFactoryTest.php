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

use SerendipityHQ\Bundle\UsersBundle\Email\PasswordRenewalEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Bridge\Twig\Mime\BodyRenderer;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Twig\Environment;

final class PasswordRenewalEmailFactoryTest extends KernelTestCase
{
    public function testBuildsTheEmailThatSaysWhyUntilWhenAndWhere(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(PasswordRenewalEmailFactory::class);
        $this->assertInstanceOf(PasswordRenewalEmailFactory::class, $factory);

        $user = new User();
        $user->setPasswordRenewalState(PasswordRenewal::PLACE_RENEWAL_FORCED);
        $user->setPasswordRenewalDeadline(new \DateTimeImmutable('2026-12-24 10:00:00'));

        $email = $factory->create($user, 'test@example.com', 'en', 'https://example.com/renew');

        $this->assertSame('test@example.com', $email->getTo()[0]->getAddress());
        $this->assertSame('Renew your password', $email->getSubject());
        $this->assertSame([], $email->getFrom());

        $twig = self::getContainer()->get('twig');
        $this->assertInstanceOf(Environment::class, $twig);
        (new BodyRenderer($twig))->render($email);

        $body = (string) $email->getTextBody();
        $this->assertStringContainsString('Your password must be renewed', $body);
        $this->assertStringContainsString('2026-12-24', $body);
        $this->assertStringContainsString('https://example.com/renew', $body);
    }

    public function testRefusesAnEmailWithoutTemplates(): void
    {
        $this->expectException(\LogicException::class);
        (new PasswordRenewalEmailFactory(null, null, null))->create(new User(), 'test@example.com');
    }
}
