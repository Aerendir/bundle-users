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
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidator;
use Symfony\Component\PropertyAccess\PropertyAccess;

final class EmailConfirmationTokenGeneratorTest extends TestCase
{
    public function testASignedTokenVerifies(): void
    {
        $user      = $this->createUser();
        $generator = $this->createGenerator('secret');
        $token     = $generator->create($user, 'test@example.com', new \DateTimeImmutable('+1 day'));
        $decoded   = $this->decode($token);

        $this->expectNotToPerformAssertions();
        $generator->verify($decoded, $user);
    }

    public function testASignatureMadeWithAnotherSecretIsRefused(): void
    {
        $user    = $this->createUser();
        $token   = $this->createGenerator('secret')->create($user, 'test@example.com', new \DateTimeImmutable('+1 day'));
        $decoded = $this->decode($token);

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $this->createGenerator('other')->verify($decoded, $user);
    }

    public function testATokenStopsWorkingOnceTheEmailIsConfirmed(): void
    {
        $user      = $this->createUser();
        $generator = $this->createGenerator('secret');
        $token     = $generator->create($user, 'test@example.com', new \DateTimeImmutable('+1 day'));
        $decoded   = $this->decode($token);
        $user->setEmailConfirmationState('confirmed');

        $this->expectException(EmailConfirmationTokenInvalid::class);
        $generator->verify($decoded, $user);
    }

    private function createUser(): User
    {
        $user = new User();
        $user->setEmail('jane@example.com');

        return $user;
    }

    private function createGenerator(string $secret): TokenGenerator
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();

        return new TokenGenerator($secret, $propertyAccessor, 'email');
    }

    /**
     * Sends the token through the string put in the link, as the manager does.
     */
    private function decode(EmailConfirmationToken $token): EmailConfirmationToken
    {
        $validator = new TokenValidator();
        $encoder   = new TokenEncoder($validator);
        $string    = $encoder->encode($token);

        return $encoder->decode($string);
    }
}
