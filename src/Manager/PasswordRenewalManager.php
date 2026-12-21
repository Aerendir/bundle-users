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
use SerendipityHQ\Bundle\UsersBundle\Exception\CurrentPasswordInvalid;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordMaxAgeNotConfigured;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Applies the transitions of the password's state machine, finds the passwords to renew and renews one. It sends no
 * email: the app does, for example with `PasswordRenewalEmailFactory`.
 *
 * It does not flush: whoever handles the input (a controller, a command) saves the users.
 *
 * @psalm-api
 */
final class PasswordRenewalManager
{
    /**
     * @param class-string $secUserClass
     */
    public function __construct(
        private readonly WorkflowInterface $passwordRenewal,
        private readonly PasswordHasherFactoryInterface $hasherFactory,
        private readonly EntityManagerInterface $entityManager,
        private readonly string $secUserClass,
        private readonly ?string $maxAge,
    ) {}

    /**
     * Whether the password is older than `shq_users.password.max_age`.
     */
    public function isOutdated(HasPasswordRenewalInterface $user, ?\DateTimeImmutable $now = null): bool
    {
        $changedAt = $user->getPasswordChangedAt();

        return null !== $changedAt && $changedAt <= $this->outdatedBefore($now ?? new \DateTimeImmutable());
    }

    /**
     * The users whose password is valid but older than `shq_users.password.max_age`.
     *
     * @return list<HasPasswordRenewalInterface>
     */
    public function findOutdated(?\DateTimeImmutable $now = null): array
    {
        /** @var list<HasPasswordRenewalInterface> $users */
        $users = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from($this->secUserClass, 'u')
            ->where('u.passwordRenewalState = :valid')
            ->andWhere('u.passwordChangedAt <= :before')
            ->setParameter('valid', PasswordRenewal::PLACE_VALID)
            ->setParameter('before', $this->outdatedBefore($now ?? new \DateTimeImmutable()))
            ->getQuery()
            ->getResult();

        return $users;
    }

    /**
     * The users whose password can be forced to renewal: all the ones not already forced.
     *
     * @return list<HasPasswordRenewalInterface>
     */
    public function findForceable(): array
    {
        /** @var list<HasPasswordRenewalInterface> $users */
        $users = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from($this->secUserClass, 'u')
            ->where('u.passwordRenewalState != :forced')
            ->setParameter('forced', PasswordRenewal::PLACE_RENEWAL_FORCED)
            ->getQuery()
            ->getResult();

        return $users;
    }

    public function canExpire(HasPasswordRenewalInterface $user): bool
    {
        return $this->passwordRenewal->can($user, PasswordRenewal::TRANSITION_EXPIRE);
    }

    /**
     * @param string|null $grace How long the user can still log in, as a relative date format (`+7 days`); null for none
     */
    public function expire(HasPasswordRenewalInterface $user, ?string $grace = null, ?\DateTimeImmutable $now = null): void
    {
        $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_EXPIRE);
        $user->setPasswordRenewalDeadline($this->deadline($grace, $now));
    }

    public function canForceRenewal(HasPasswordRenewalInterface $user): bool
    {
        return $this->passwordRenewal->can($user, PasswordRenewal::TRANSITION_FORCE_RENEWAL);
    }

    /**
     * @param string|null $grace How long the user can still log in, as a relative date format (`+7 days`); null for none
     */
    public function forceRenewal(HasPasswordRenewalInterface $user, ?string $grace = null, ?\DateTimeImmutable $now = null): void
    {
        $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_FORCE_RENEWAL);
        $user->setPasswordRenewalDeadline($this->deadline($grace, $now));
    }

    public function canRenew(HasPasswordRenewalInterface $user): bool
    {
        return $this->passwordRenewal->can($user, PasswordRenewal::TRANSITION_RENEW);
    }

    /**
     * The dedicated flow: the user proves who it is with the current password and gives the new one, which is hashed
     * when the user is flushed.
     */
    public function renew(HasPasswordRenewalInterface&HasPlainPasswordInterface $user, string $currentPassword, string $newPassword): void
    {
        $hashed = $user->getPassword();

        if (null === $hashed || false === $this->hasherFactory->getPasswordHasher($user)->verify($hashed, $currentPassword)) {
            throw new CurrentPasswordInvalid('The current password is not valid.');
        }

        $user->setPlainPassword($newPassword);
        $this->markRenewed($user);
    }

    /**
     * The user has a new password, whatever the way it got it (the renewal or a reset): it is valid again.
     */
    public function markRenewed(HasPasswordRenewalInterface $user): void
    {
        if ($this->canRenew($user)) {
            $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_RENEW);
        }

        $user->setPasswordRenewalDeadline(null);
    }

    private function outdatedBefore(\DateTimeImmutable $now): \DateTimeImmutable
    {
        if (null === $this->maxAge) {
            throw new PasswordMaxAgeNotConfigured();
        }

        return $now->modify('-' . ltrim($this->maxAge, '+'));
    }

    private function deadline(?string $grace, ?\DateTimeImmutable $now): \DateTimeImmutable
    {
        $now ??= new \DateTimeImmutable();

        return null === $grace ? $now : $now->modify($grace);
    }
}
