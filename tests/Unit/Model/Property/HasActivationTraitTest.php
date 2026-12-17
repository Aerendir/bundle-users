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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Model\Property;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasActivationTrait;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;

final class HasActivationTraitTest extends TestCase
{
    /**
     * A new user is active; the state the marking store writes decides whether it still is.
     */
    public function testHasActivationTrait(): void
    {
        $mock = new class {
            use HasActivationTrait;
        };

        $this->assertTrue($mock->isActive());
        $this->assertSame(Activation::PLACE_ACTIVE, $mock->getActivationState());

        $mock->setActivationState(Activation::PLACE_DEACTIVATED);
        $this->assertFalse($mock->isActive());
        $this->assertSame(Activation::PLACE_DEACTIVATED, $mock->getActivationState());

        $mock->setActivationState(Activation::PLACE_ACTIVE);
        $this->assertTrue($mock->isActive());
    }
}
