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

namespace SerendipityHQ\Bundle\UsersBundle\Manager;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasRolesInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Security\Core\User\UserInterface;

interface UsersManagerInterface
{
    public function __construct(
        string $provider,
        string $secUserClass,
        string $secUserProperty,
        EventDispatcherInterface $dispatcher,
        EntityManagerInterface $entityManager,
        PropertyAccessor $propertyAccessor,
    );

    /**
     * Without a password the user has none: it signs in some other way, and the app decides which.
     */
    public function create(string|\Stringable $unique, ?string $pass = null): UserInterface;

    public function load(string|\Stringable $primaryProperty): ?UserInterface;

    /**
     * @param HasRolesInterface|UserInterface $user
     * @param string|string[]                 $rolesToAdd
     *
     * @return HasRolesInterface|UserInterface
     */
    public function addRoles($user, $rolesToAdd);

    /**
     * @param HasRolesInterface|UserInterface $user
     * @param string|string[]                 $rolesToRemove
     *
     * @return HasRolesInterface|UserInterface
     */
    public function removeRoles($user, $rolesToRemove);
}
