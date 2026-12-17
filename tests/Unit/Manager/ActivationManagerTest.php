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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Manager;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Manager\ActivationManager;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;
use Symfony\Component\Workflow\DefinitionBuilder;
use Symfony\Component\Workflow\MarkingStore\MethodMarkingStore;
use Symfony\Component\Workflow\StateMachine;
use Symfony\Component\Workflow\Transition;

final class ActivationManagerTest extends TestCase
{
    public function testDeactivatesAndActivatesAUser(): void
    {
        $manager = $this->createManager();
        $user    = new User();

        $this->assertFalse($manager->canActivate($user));
        $this->assertTrue($manager->canDeactivate($user));

        $manager->deactivate($user);
        $this->assertFalse($user->isActive());
        $this->assertSame(Activation::PLACE_DEACTIVATED, $user->getActivationState());
        $this->assertTrue($manager->canActivate($user));
        $this->assertFalse($manager->canDeactivate($user));

        $manager->activate($user);
        $this->assertTrue($user->isActive());
    }

    private function createManager(): ActivationManager
    {
        $definition = Activation::definition();
        $builder    = new DefinitionBuilder([Activation::PLACE_ACTIVE, Activation::PLACE_DEACTIVATED]);
        $builder->setInitialPlaces([Activation::PLACE_ACTIVE]);
        $builder->addTransition(new Transition(Activation::TRANSITION_ACTIVATE, Activation::PLACE_DEACTIVATED, Activation::PLACE_ACTIVE));
        $builder->addTransition(new Transition(Activation::TRANSITION_DEACTIVATE, Activation::PLACE_ACTIVE, Activation::PLACE_DEACTIVATED));

        $this->assertSame(Activation::PLACE_ACTIVE, $definition['initial_marking']);

        return new ActivationManager(new StateMachine($builder->build(), new MethodMarkingStore(true, Activation::PROPERTY), null, Activation::NAME));
    }
}
