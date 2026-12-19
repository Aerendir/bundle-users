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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Util;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\ResetPasswordTokenComponents;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\PasswordResetToken;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class PasswordResetTokenGeneratorTest extends TestCase
{
    public function testCreatesASelectorAndAVerifierOfTheExpectedLength(): void
    {
        $user       = (new User())->setEmail('jane@example.com');
        $components = $this->createGenerator('secret')->create($user, new \DateTimeImmutable('+1 hour'));
        $public     = $components->getPublicToken();

        $this->assertSame(ResetPasswordTokenComponents::TOKEN_SELECTOR_LENGTH, strlen($components->getSelector()));
        $this->assertSame(ResetPasswordTokenComponents::TOKEN_SELECTOR_LENGTH + ResetPasswordTokenComponents::TOKEN_VERIFIER_LENGTH, strlen($public));
        $this->assertSame($components->getSelector(), substr($public, 0, ResetPasswordTokenComponents::TOKEN_SELECTOR_LENGTH));
        $this->assertNotSame('', $components->getHashedToken());
    }

    public function testAStoredTokenVerifiesWithItsPublicToken(): void
    {
        $generator        = $this->createGenerator('secret');
        $user             = (new User())->setEmail('jane@example.com');
        [$token, $public] = $this->createStoredToken($generator, $user);

        $this->expectNotToPerformAssertions();
        $generator->verify($token, $public);
    }

    public function testAnotherVerifierIsRefused(): void
    {
        $generator        = $this->createGenerator('secret');
        $user             = (new User())->setEmail('jane@example.com');
        [$token, $public] = $this->createStoredToken($generator, $user);
        $tampered         = substr($public, 0, ResetPasswordTokenComponents::TOKEN_SELECTOR_LENGTH) . str_repeat('x', ResetPasswordTokenComponents::TOKEN_VERIFIER_LENGTH);

        $this->expectException(PasswordResetTokenInvalid::class);
        $generator->verify($token, $tampered);
    }

    public function testATokenSignedWithAnotherSecretIsRefused(): void
    {
        $user             = (new User())->setEmail('jane@example.com');
        [$token, $public] = $this->createStoredToken($this->createGenerator('secret'), $user);

        $this->expectException(PasswordResetTokenInvalid::class);
        $this->createGenerator('other')->verify($token, $public);
    }

    /**
     * @return array{0: PasswordResetToken, 1: string}
     */
    private function createStoredToken(TokenGenerator $generator, User $user): array
    {
        $expiresAt  = new \DateTimeImmutable('+1 hour');
        $components = $generator->create($user, $expiresAt);
        $token      = new PasswordResetToken($user);
        $token->activate($expiresAt, $components->getSelector(), $components->getHashedToken());

        return [$token, $components->getPublicToken()];
    }

    private function createGenerator(string $secret): TokenGenerator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenGenerator($secret, $propertyAccessor, 'email');
    }
}
