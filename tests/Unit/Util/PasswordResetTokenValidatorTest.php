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
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\PasswordResetToken;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenValidator;
use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * The generator activates the stored token, the validator checks the link against it.
 */
final class PasswordResetTokenValidatorTest extends TestCase
{
    public function testTheGeneratorActivatesTheStoredToken(): void
    {
        $resetToken = $this->createResetToken();
        $public     = $this->createGenerator('secret')->create($resetToken, new \DateTimeImmutable('+1 hour'));

        $this->assertSame($public->getSelector(), $resetToken->getSelector());
        $this->assertNotSame('', $resetToken->getHashedToken());
        $this->assertNotSame($public->getVerifier(), $resetToken->getHashedToken());
    }

    public function testTheTokenOfTheLinkIsValid(): void
    {
        $resetToken = $this->createResetToken();
        $public     = $this->createGenerator('secret')->create($resetToken, new \DateTimeImmutable('+1 hour'));

        $this->expectNotToPerformAssertions();
        $this->createValidator('secret')->validate($resetToken, $public);
    }

    public function testAnotherVerifierIsRefused(): void
    {
        $resetToken = $this->createResetToken();
        $public     = $this->createGenerator('secret')->create($resetToken, new \DateTimeImmutable('+1 hour'));
        $tampered   = new PasswordResetTokenPublic($public->getSelector(), str_repeat('x', PasswordResetTokenPublic::VERIFIER_LENGTH));

        $this->expectException(PasswordResetTokenInvalid::class);
        $this->createValidator('secret')->validate($resetToken, $tampered);
    }

    public function testAnotherSelectorIsRefused(): void
    {
        $resetToken = $this->createResetToken();
        $public     = $this->createGenerator('secret')->create($resetToken, new \DateTimeImmutable('+1 hour'));
        $tampered   = new PasswordResetTokenPublic(str_repeat('x', PasswordResetTokenPublic::SELECTOR_LENGTH), $public->getVerifier());

        $this->expectException(PasswordResetTokenInvalid::class);
        $this->createValidator('secret')->validate($resetToken, $tampered);
    }

    public function testATokenHashedWithAnotherSecretIsRefused(): void
    {
        $resetToken = $this->createResetToken();
        $public     = $this->createGenerator('secret')->create($resetToken, new \DateTimeImmutable('+1 hour'));

        $this->expectException(PasswordResetTokenInvalid::class);
        $this->createValidator('other')->validate($resetToken, $public);
    }

    private function createResetToken(): PasswordResetToken
    {
        $user = (new User())->setEmail('jane@example.com');

        return new PasswordResetToken($user);
    }

    private function createGenerator(string $secret): TokenGenerator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenGenerator($secret, $propertyAccessor, 'email');
    }

    private function createValidator(string $secret): TokenValidator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenValidator($secret, $propertyAccessor, 'email');
    }
}
