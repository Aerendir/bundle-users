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
 * A user whose password renewal is tracked by the state machine `shq_users_password_renewal`.
 *
 * Change the state through the state machine, never by setting it: the setter is for its marking store.
 */
interface HasPasswordRenewalInterface
{
    public function getPasswordRenewalState(): string;

    /**
     * @param array<array-key, mixed> $context
     */
    public function setPasswordRenewalState(string $passwordRenewalState, array $context = []): void;

    /**
     * When the password was set or last changed: null only for a user that never had one.
     */
    public function getPasswordChangedAt(): ?\DateTimeImmutable;

    public function setPasswordChangedAt(\DateTimeImmutable $passwordChangedAt): void;

    /**
     * Until when a user whose password is to renew can still log in: null when the password is valid.
     */
    public function getPasswordRenewalDeadline(): ?\DateTimeImmutable;

    public function setPasswordRenewalDeadline(?\DateTimeImmutable $passwordRenewalDeadline): void;

    public function isPasswordRenewalRequired(): bool;
}
