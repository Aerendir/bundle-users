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

use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Exception\NotificationClassNotConfigured;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationChannelEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class NotificationManagerTest extends TestCase
{
    public function testRefusesToRecordWithoutTheClassOfTheNotifications(): void
    {
        $manager = new NotificationManager($this->createStub(EntityManagerInterface::class), new EventDispatcher(), null);

        $this->expectException(NotificationClassNotConfigured::class);
        $manager->record(new InMemoryUser('test', null), NotificationTypeEnum::PasswordExpiryWarning, NotificationChannelEnum::Email);
    }
}
