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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Functional\Security;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\EventListener\LastLoginListener;
use SerendipityHQ\Bundle\UsersBundle\Manager\LastLoginManager;
use SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\Token\PostAuthenticationToken;
use Symfony\Component\Security\Http\Event\InteractiveLoginEvent;

final class LastLoginListenerTest extends KernelTestCase
{
    public function testALoginIsRecordedAndSaved(): void
    {
        $user          = new User();
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->once())->method('flush');
        $before = new \DateTimeImmutable();

        (new LastLoginListener(new LastLoginManager(), $entityManager))->onInteractiveLogin($this->loginOf($user));

        $this->assertGreaterThanOrEqual($before, $user->getLastLoginAt());
    }

    public function testAUserWithoutALastLoginChangesNothing(): void
    {
        $entityManager = $this->createMock(EntityManagerInterface::class);
        $entityManager->expects($this->never())->method('flush');

        (new LastLoginListener(new LastLoginManager(), $entityManager))->onInteractiveLogin($this->loginOf($this->createMock(UserInterface::class)));
    }

    /**
     * Each firewall has a dispatcher of its own, to which Symfony adds the listeners of the security's events.
     */
    public function testItListensToTheLoginsOfEveryFirewall(): void
    {
        self::bootKernel();

        $dispatcher = self::getContainer()->get('security.event_dispatcher.main');
        $this->assertInstanceOf(EventDispatcherInterface::class, $dispatcher);

        $classes = [];
        foreach ($dispatcher->getListeners('security.interactive_login') as $listener) {
            if (is_array($listener) && is_object($listener[0])) {
                $classes[] = $listener[0]::class;
            }
        }

        $this->assertContains(LastLoginListener::class, $classes);
    }

    private function loginOf(UserInterface $user): InteractiveLoginEvent
    {
        return new InteractiveLoginEvent(new Request(), new PostAuthenticationToken($user, 'main', []));
    }
}
