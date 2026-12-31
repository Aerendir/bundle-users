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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Unit\Event;

use PHPUnit\Framework\TestCase;
use SerendipityHQ\Bundle\UsersBundle\Event\EmailConfirmationRequestedEvent;

final class EmailConfirmationRequestedEventTest extends TestCase
{
    public function testAnAppThatKeepsNoLogGetsTheLinkAllTheSame(): void
    {
        $event = new EmailConfirmationRequestedEvent('token_string', 'test@example.com');

        $this->assertSame('token_string', $event->getToken());
        $this->assertSame('test@example.com', $event->getEmail());
        $this->assertNull($event->getNotification());
    }
}
