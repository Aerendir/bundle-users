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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Helper;

use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class PasswordResetHelperTest extends TestCase
{
    private TokenGenerator $generator;
    private MockObject $session;
    private MockObject $requestStack;
    private PasswordResetHelper $helper;

    protected function setUp(): void
    {
        $this->generator    = self::createGenerator();
        $this->session      = $this->createMock(SessionInterface::class);
        $this->requestStack = $this->getMockBuilder(RequestStack::class)
            ->disableOriginalConstructor()
            ->getMock();

        $this->requestStack->method('getSession')->willReturn($this->session);

        $this->helper = new PasswordResetHelper($this->generator, $this->requestStack);
    }

    public function testGetPasswordResetTokenGenerator(): void
    {
        $this->assertSame($this->generator, $this->helper->getPasswordResetTokenGenerator());
    }

    public function testAllowAccessToPageCheckYourEmail(): void
    {
        $this->session->expects($this->once())
            ->method('set')
            ->with(PasswordResetHelper::RESET_PASSWORD_1_CHECK_EMAIL, true);

        $this->helper->allowAccessToPageCheckYourEmail();
    }

    public function testCanAccessPageCheckYourEmail(): void
    {
        $this->session->expects($this->once())
            ->method('has')
            ->with(PasswordResetHelper::RESET_PASSWORD_1_CHECK_EMAIL)
            ->willReturn(true);

        $this->assertTrue($this->helper->canAccessPageCheckYourEmail());
    }

    public function testStoreTokenInSession(): void
    {
        $this->session->expects($this->once())
            ->method('set')
            ->with(PasswordResetHelper::RESET_PASSWORD_2_PUBLIC_TOKEN, 'some-token');

        $this->helper->storeTokenInSession('some-token');
    }

    public function testGetTokenFromSession(): void
    {
        $this->session->expects($this->once())
            ->method('get')
            ->with(PasswordResetHelper::RESET_PASSWORD_2_PUBLIC_TOKEN)
            ->willReturn('some-token');

        $this->assertSame('some-token', $this->helper->getTokenFromSession());
    }

    /**
     * Without a token in the session the app gets null, not an error: it decides where to send the user.
     */
    public function testGetTokenFromSessionWithoutAToken(): void
    {
        $this->session->expects($this->once())
            ->method('get')
            ->with(PasswordResetHelper::RESET_PASSWORD_2_PUBLIC_TOKEN)
            ->willReturn(null);

        $this->assertNull($this->helper->getTokenFromSession());
    }

    public function testCleanSessionAfterReset(): void
    {
        $this->session->expects($this->exactly(2))
            ->method('remove')
            ->with($this->callback(function ($argument): bool {
                static $count = 0;
                $expected     = [
                    PasswordResetHelper::RESET_PASSWORD_1_CHECK_EMAIL,
                    PasswordResetHelper::RESET_PASSWORD_2_PUBLIC_TOKEN,
                ];

                return $argument === $expected[$count++];
            }));

        $this->helper->cleanSessionAfterReset();
    }

    public function testActivateResetToken(): void
    {
        $user       = (new User())->setEmail('jane@example.com');
        $resetToken = $this->createMock(PasswordResetTokenInterface::class);
        $resetToken->method('getUser')->willReturn($user);

        $resetToken->expects($this->once())
            ->method('activate')
            ->with(
                $this->isInstanceOf(\DateTimeImmutable::class),
                $this->isString(),
                $this->isString(),
            );

        $result = $this->helper->activateResetToken($resetToken);

        $this->assertSame(PasswordResetTokenPublic::SELECTOR_LENGTH, strlen($result->getSelector()));
        $this->assertSame(PasswordResetTokenPublic::VERIFIER_LENGTH, strlen($result->getVerifier()));
    }

    /**
     * The lifetime set in the configuration decides when the token expires.
     */
    public function testTheTokenLastsTheConfiguredLifetime(): void
    {
        $generator    = self::createGenerator();
        $requestStack = $this->createMock(RequestStack::class);
        $requestStack->method('getSession')->willReturn($this->createMock(SessionInterface::class));

        $helper     = new PasswordResetHelper($generator, $requestStack, 600);
        $resetToken = $this->createMock(PasswordResetTokenInterface::class);
        $resetToken->method('getUser')->willReturn((new User())->setEmail('jane@example.com'));

        $before = new \DateTimeImmutable('+600 seconds');
        $resetToken->expects($this->once())
            ->method('activate')
            ->with($this->callback(static function (\DateTimeImmutable $expiresAt) use ($before): bool {
                $after = new \DateTimeImmutable('+600 seconds');

                return $expiresAt >= $before && $expiresAt <= $after;
            }), $this->isString(), $this->isString());

        $helper->activateResetToken($resetToken);

        $this->assertSame(600, $helper->getTokenLifetime());
    }

    public function testTheDefaultLifetimeIsOneHour(): void
    {
        $this->assertSame(3600, $this->helper->getTokenLifetime());
    }

    private static function createGenerator(): TokenGenerator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenGenerator('secret', $propertyAccessor, 'email');
    }
}
