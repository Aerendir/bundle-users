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

    public function setPasswordRenewalState(string $passwordRenewalState): void;

    /**
     * When the password was set or last changed: null only for a user that never had one.
     */
    public function getPasswordChangedAt(): ?\DateTimeImmutable;

    public function setPasswordChangedAt(\DateTimeImmutable $passwordChangedAt): void;

    /**
     * When the password expires, from which on the login is refused: set at every change of the password from
     * `shq_users.password.max_age`, and moved by a forced renewal. Null when it never expires.
     */
    public function getPasswordExpiresAt(): ?\DateTimeImmutable;

    public function setPasswordExpiresAt(?\DateTimeImmutable $passwordExpiresAt): void;

    public function isPasswordRenewalRequired(): bool;
}
