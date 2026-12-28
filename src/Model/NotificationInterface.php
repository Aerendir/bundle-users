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

namespace SerendipityHQ\Bundle\UsersBundle\Model;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A notification the bundle asked to send to a user: what, through which channel, about what, and how it went.
 *
 * The app writes the class, as it writes the user: with an identifier and the user it belongs to, any other data it
 * wants to keep, a constructor without arguments, and `NotificationTrait` for the rest. The bundle creates it, fills it
 * through these setters and dispatches `NotificationCreatedEvent`, so the app can fill what is its own.
 */
interface NotificationInterface
{
    /** The warning that the password of the user is about to expire. */
    public const TYPE_PASSWORD_EXPIRY_WARNING = 'password_expiry_warning';

    /** The link that confirms an email of the user. */
    public const TYPE_EMAIL_CONFIRMATION = 'email_confirmation';

    /** The link to reset the password, asked for by the user. */
    public const TYPE_PASSWORD_RESET = 'password_reset';

    /** The request to renew the password, expired or forced. */
    public const TYPE_PASSWORD_RENEWAL = 'password_renewal';

    public const CHANNEL_EMAIL = 'email';

    /** The header of an email that names the notification it carries, read back once the email is sent or failed. */
    public const EMAIL_HEADER = 'X-SHQ-Users-Notification';

    /**
     * Null until the notification is saved.
     */
    public function getId(): int|string|null;

    public function getUser(): UserInterface;

    public function setUser(UserInterface $user): void;

    /**
     * One of the `TYPE_*` constants.
     */
    public function getType(): string;

    public function setType(string $type): void;

    /**
     * One of the `CHANNEL_*` constants.
     */
    public function getChannel(): string;

    public function setChannel(string $channel): void;

    /**
     * What the notification is about, so that the same one is not sent twice: for the warning of an expiry and
     * the request of a renewal, the date the password expires; for the confirmation of an email, the email.
     */
    public function getReference(): ?string;

    public function setReference(?string $reference): void;

    /**
     * When the bundle asked the app to send it.
     */
    public function getQueuedAt(): \DateTimeImmutable;

    public function setQueuedAt(\DateTimeImmutable $queuedAt): void;

    /**
     * When the mailer handed it to the server; null until then.
     */
    public function getSentAt(): ?\DateTimeImmutable;

    public function setSentAt(?\DateTimeImmutable $sentAt): void;

    /**
     * When the mailer failed to send it; null unless it did.
     */
    public function getFailedAt(): ?\DateTimeImmutable;

    public function setFailedAt(?\DateTimeImmutable $failedAt): void;
}
