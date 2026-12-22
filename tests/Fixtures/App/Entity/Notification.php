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

namespace SerendipityHQ\Bundle\UsersBundle\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTrait;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * As an app writes it: the bundle creates it without arguments, then sets the user and the rest.
 *
 * @psalm-suppress MissingConstructor
 * @psalm-suppress ClassMustBeFinal
 */
#[ORM\Entity]
#[ORM\Table(name: 'notifications')]
class Notification implements NotificationInterface
{
    use NotificationTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    /** A datum of the app's own, filled when the bundle creates the notification. */
    #[ORM\Column(nullable: true)]
    private ?string $campaign = null;

    #[\Override]
    public function getId(): ?int
    {
        return $this->id;
    }

    #[\Override]
    public function getUser(): UserInterface
    {
        return $this->user;
    }

    #[\Override]
    public function setUser(UserInterface $user): void
    {
        \assert($user instanceof User);
        $this->user = $user;
    }

    public function getCampaign(): ?string
    {
        return $this->campaign;
    }

    public function setCampaign(?string $campaign): void
    {
        $this->campaign = $campaign;
    }
}
