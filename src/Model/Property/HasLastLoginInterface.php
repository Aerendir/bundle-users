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

namespace SerendipityHQ\Bundle\UsersBundle\Model\Property;

/**
 * A user whose last login the bundle records, whatever the way it logs in.
 *
 * @psalm-api
 */
interface HasLastLoginInterface
{
    /**
     * Null until the user logs in for the first time.
     */
    public function getLastLoginAt(): ?\DateTimeImmutable;

    public function setLastLoginAt(\DateTimeImmutable $lastLoginAt): void;
}
