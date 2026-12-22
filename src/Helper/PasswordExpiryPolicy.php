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

namespace SerendipityHQ\Bundle\UsersBundle\Helper;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;

/**
 * When a password expires, and from when its user is warned, from `shq_users.password.max_age` and
 * `shq_users.password.warning_period`. It reads the user and changes nothing.
 *
 * @psalm-api
 */
final class PasswordExpiryPolicy
{
    /**
     * @param string|null $maxAge        How old a password can get, as a relative date format ("90 days"); null: it never expires
     * @param string|null $warningPeriod How long before the expiry the user is warned ("14 days"); null: not before it expires
     */
    public function __construct(
        private readonly ?string $maxAge = null,
        private readonly ?string $warningPeriod = null,
    ) {}

    /**
     * When a password set at `$changedAt` expires: null when passwords do not expire.
     */
    public function expiresAt(\DateTimeImmutable $changedAt): ?\DateTimeImmutable
    {
        return null === $this->maxAge ? null : self::shift($changedAt, '+' . ltrim($this->maxAge, '+'));
    }

    /**
     * Whether the login of the user is refused: its password expired, or is to renew and has no date.
     */
    public function isExpired(HasPasswordRenewalInterface $user, \DateTimeImmutable $now): bool
    {
        $expiresAt = $user->getPasswordExpiresAt();

        if (null === $expiresAt) {
            return PasswordRenewal::PLACE_VALID !== $user->getPasswordRenewalState();
        }

        return $expiresAt <= $now;
    }

    /**
     * Whether the user still logs in but has to be told its password is about to expire: always, before the date a
     * forced renewal set; within the warning period, before the date its age set.
     */
    public function isInWarningPeriod(HasPasswordRenewalInterface $user, \DateTimeImmutable $now): bool
    {
        $expiresAt = $user->getPasswordExpiresAt();

        if (null === $expiresAt || $expiresAt <= $now) {
            return false;
        }

        if (PasswordRenewal::PLACE_RENEWAL_FORCED === $user->getPasswordRenewalState()) {
            return true;
        }

        return null !== $this->warningPeriod && $expiresAt <= $this->warnedUntil($now);
    }

    /**
     * The latest expiry whose user is in its warning period at `$now`: null when there is no warning period.
     */
    public function warnedUntil(\DateTimeImmutable $now): ?\DateTimeImmutable
    {
        return null === $this->warningPeriod ? null : self::shift($now, '+' . ltrim($this->warningPeriod, '+'));
    }

    /**
     * `$date` moved by `$modifier`, a date or a relative date format; a modifier PHP cannot read is refused.
     */
    public static function shift(\DateTimeImmutable $date, string $modifier): \DateTimeImmutable
    {
        $shifted = @$date->modify($modifier);

        if (false === $shifted) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a date nor a relative date format.', $modifier));
        }

        return $shifted;
    }
}
