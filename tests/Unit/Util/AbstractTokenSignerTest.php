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
use SerendipityHQ\Bundle\UsersBundle\Util\AbstractTokenSigner;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;

final class AbstractTokenSignerTest extends TestCase
{
    public function testTheSameDataSignedForTwoPurposesGiveTwoSignatures(): void
    {
        $data = ['jane@example.com', 1];

        $confirmation = $this->sign('email_confirmation', $data);
        $reset        = $this->sign('password_reset', $data);

        $this->assertNotSame($confirmation, $reset);
    }

    public function testTheSameDataSignedForTheSamePurposeGiveTheSameSignature(): void
    {
        $data = ['jane@example.com', 1];

        $first  = $this->sign('email_confirmation', $data);
        $second = $this->sign('email_confirmation', $data);

        $this->assertSame($first, $second);
    }

    /**
     * @param array<array-key, mixed> $data
     */
    private function sign(string $purpose, array $data): string
    {
        $propertyAccessor = PropertyAccess::createPropertyAccessor();
        $signer           = new class('secret', $propertyAccessor, 'email', $purpose) extends AbstractTokenSigner {
            public function __construct(
                string $appSecret,
                PropertyAccessorInterface $propertyAccessor,
                string $userIdentifierProperty,
                private readonly string $purpose,
            ) {
                parent::__construct($appSecret, $propertyAccessor, $userIdentifierProperty);
            }

            /**
             * @param array<array-key, mixed> $data
             */
            public function signForTest(array $data): string
            {
                return $this->hmac($data);
            }

            #[\Override]
            protected function getPurpose(): string
            {
                return $this->purpose;
            }
        };

        return $signer->signForTest($data);
    }
}
