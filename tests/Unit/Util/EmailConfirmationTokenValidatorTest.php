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
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidator;
use Symfony\Component\PropertyAccess\PropertyAccess;

/**
 * The generator signs, the validator checks: the tests create a token with the one and check it with the other.
 */
final class EmailConfirmationTokenValidatorTest extends TestCase
{
    public function testATokenCreatedForTheUserIsValid(): void
    {
        $user  = $this->createUser('jane@example.com');
        $token = $this->createToken('secret', $user);

        $this->expectNotToPerformAssertions();
        $this->createValidator('secret')->validate($user, $token);
    }

    public function testATokenSignedWithAnotherSecretIsRefused(): void
    {
        $user  = $this->createUser('jane@example.com');
        $token = $this->createToken('secret', $user);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $this->createValidator('other')->validate($user, $token);
    }

    public function testATokenStopsWorkingOnceTheEmailIsConfirmed(): void
    {
        $user  = $this->createUser('jane@example.com');
        $token = $this->createToken('secret', $user);
        $user->setEmailConfirmationState('confirmed');

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $this->createValidator('secret')->validate($user, $token);
    }

    public function testATokenOfAnotherUserIsRefused(): void
    {
        $jane  = $this->createUser('jane@example.com');
        $john  = $this->createUser('john@example.com');
        $token = $this->createToken('secret', $jane);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $this->createValidator('secret')->validate($john, $token);
    }

    private function createUser(string $email): User
    {
        $user = new User();
        $user->setEmail($email);

        return $user;
    }

    /**
     * Creates the token and sends it through the string put in the link, as the manager does.
     */
    private function createToken(string $secret, User $user): EmailConfirmationTokenInterface
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $generator        = new TokenGenerator($secret, $propertyAccessor, 'email', EmailConfirmationToken::class);
        $encoder          = new TokenEncoder(EmailConfirmationToken::class);
        $token            = $generator->create($user, 'test@example.com', new \DateTimeImmutable('+1 day'));
        $string           = $encoder->encode($token);

        return $encoder->decode($string);
    }

    private function createValidator(string $secret): TokenValidator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenValidator($secret, $propertyAccessor, 'email');
    }
}
