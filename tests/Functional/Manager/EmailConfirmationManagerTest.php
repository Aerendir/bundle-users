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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Manager;

use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Manager\EmailConfirmationManager;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Factories\UserFactory;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Bundle\FrameworkBundle\Test\MailerAssertionsTrait;
use Zenstruck\Foundry\Attribute\ResetDatabase;

#[ResetDatabase]
final class EmailConfirmationManagerTest extends KernelTestCase
{
    use MailerAssertionsTrait;

    public function testANewUserHasItsEmailUnconfirmed(): void
    {
        self::bootKernel();
        $user = UserFactory::createOne(['email' => 'test@example.com']);

        $this->assertFalse($user->isEmailConfirmed());
    }

    public function testTheTokenConfirmsTheEmailOfItsUser(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $confirmed = $manager->confirmWithToken($manager->createToken($user, 'test@example.com'));

        $this->assertSame($user, $confirmed);
        $this->assertTrue($user->isEmailConfirmed());
        $this->assertFalse($manager->canConfirm($user));
    }

    public function testATokenWorksOnlyOnce(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $token   = $manager->createToken($user, 'test@example.com');
        $manager->confirmWithToken($token);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $manager->confirmWithToken($token);
    }

    public function testTheTokenSaysWhichEmailItConfirms(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $this->assertSame('other@example.com', $manager->readEmail($manager->createToken($user, 'other@example.com')));
    }

    public function testAnExpiredTokenIsRefused(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);
        $token   = $manager->createToken($user, 'test@example.com', new \DateTimeImmutable('-2 days'));

        $this->expectException(EmailConfirmationTokenExpired::class);
        $manager->confirmWithToken($token);
    }

    public function testTheEmailIsConfirmedWithoutAToken(): void
    {
        self::bootKernel();
        $manager = $this->getManager();
        $user    = UserFactory::createOne(['email' => 'test@example.com']);

        $manager->confirm($user);

        $this->assertTrue($user->isEmailConfirmed());
    }

    public function testTheConfirmationEmailCarriesTheLinkInTheLocaleAsked(): void
    {
        self::bootKernel();
        UserFactory::createOne(['email' => 'test@example.com']);

        $this->getManager()->sendConfirmationEmail('test@example.com', 'https://example.com/confirm?token=abc', 'it');

        $this->assertEmailCount(1);
        $email = $this->getMailerMessage();
        $this->assertNotNull($email);
        $this->assertEmailAddressContains($email, 'To', 'test@example.com');
        $this->assertEmailHeaderSame($email, 'Subject', 'Conferma la tua email');
        $this->assertEmailTextBodyContains($email, 'https://example.com/confirm?token=abc');
        $this->assertEmailTextBodyContains($email, 'Conferma la tua email aprendo questo link');
    }

    private function getManager(): EmailConfirmationManager
    {
        $manager = self::getContainer()->get(EmailConfirmationManager::class);
        $this->assertInstanceOf(EmailConfirmationManager::class, $manager);

        return $manager;
    }
}
