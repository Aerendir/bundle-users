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
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordExpiryWarningEvent;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordRenewalRequestedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\CurrentPasswordInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationChannelEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\PasswordExpiryWarnings;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordExpiryPolicy;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Component\PasswordHasher\Hasher\PasswordHasherFactoryInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Workflow\WorkflowInterface;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Applies the transitions of the password's state machine, moves the date its password expires, finds the passwords to
 * act on and renews one. It sends no email: it dispatches the events an app sends them from, for example with
 * `PasswordRenewalEmailFactory`.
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
        private readonly EventDispatcherInterface $dispatcher,
        private readonly PasswordExpiryPolicy $expiryPolicy,
        private readonly string $secUserClass,
        private readonly ?NotificationManager $notificationManager = null,
    ) {}

    /**
     * The users whose password is still valid although its expiry has come.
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
            ->andWhere('u.passwordExpiresAt <= :now')
            ->setParameter('valid', PasswordRenewal::PLACE_VALID)
            ->setParameter('now', $now ?? new \DateTimeImmutable())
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
        return $this->findByState('!=', PasswordRenewal::PLACE_RENEWAL_FORCED);
    }

    /**
     * The users whose expiry follows the age of their password: all the valid ones.
     *
     * @return list<HasPasswordRenewalInterface>
     */
    public function findValid(): array
    {
        return $this->findByState('=', PasswordRenewal::PLACE_VALID);
    }

    public function canExpire(HasPasswordRenewalInterface $user): bool
    {
        return $this->passwordRenewal->can($user, PasswordRenewal::TRANSITION_EXPIRE);
    }

    /**
     * Marks the password as expired: the login is already refused from its expiry on, this records it on the user.
     */
    public function expire(HasPasswordRenewalInterface $user): void
    {
        $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_EXPIRE);
    }

    /**
     * Expires the password only when it is still valid and its expiry has come; whether it did.
     */
    public function expireWhenOutdated(HasPasswordRenewalInterface $user, ?\DateTimeImmutable $now = null): bool
    {
        if (PasswordRenewal::PLACE_VALID !== $user->getPasswordRenewalState() || false === $this->expiryPolicy->isExpired($user, $now ?? new \DateTimeImmutable())) {
            return false;
        }

        $this->expire($user);

        return true;
    }

    /**
     * Expires every password whose expiry has come.
     *
     * @return list<HasPasswordRenewalInterface> The users whose password expired
     */
    public function expireOutdated(?\DateTimeImmutable $now = null): array
    {
        $users = $this->findOutdated($now);

        foreach ($users as $user) {
            $this->expire($user);
        }

        return $users;
    }

    public function canForceRenewal(HasPasswordRenewalInterface $user): bool
    {
        return $this->passwordRenewal->can($user, PasswordRenewal::TRANSITION_FORCE_RENEWAL);
    }

    /**
     * @param \DateTimeImmutable|null $at When the password expires; null: now
     */
    public function forceRenewal(HasPasswordRenewalInterface $user, ?\DateTimeImmutable $at = null): void
    {
        $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_FORCE_RENEWAL);
        $user->setPasswordExpiresAt($at ?? new \DateTimeImmutable());
    }

    /**
     * Forces every user to renew its password, whatever its age.
     *
     * @param \DateTimeImmutable|null $at When the passwords expire; null: now
     *
     * @return list<HasPasswordRenewalInterface> The users forced
     */
    public function forceRenewalOfAll(?\DateTimeImmutable $at = null): array
    {
        $at ??= new \DateTimeImmutable();
        $users = $this->findForceable();

        foreach ($users as $user) {
            $this->forceRenewal($user, $at);
        }

        return $users;
    }

    /**
     * Sets when the password expires from the age `shq_users.password.max_age` allows: for a user whose expiry was set
     * under another `max_age`. Without `max_age`, the password no longer expires.
     */
    public function recomputeExpiry(HasPasswordRenewalInterface $user): void
    {
        $changedAt = $user->getPasswordChangedAt();

        $user->setPasswordExpiresAt(null === $changedAt ? null : $this->expiryPolicy->calculateExpiresAt($changedAt));
    }

    /**
     * Recomputes the expiry of every valid password, after `shq_users.password.max_age` changed.
     *
     * @return list<HasPasswordRenewalInterface> The users whose expiry was recomputed
     */
    public function recomputeExpiries(): array
    {
        $users = $this->findValid();

        foreach ($users as $user) {
            $this->recomputeExpiry($user);
        }

        return $users;
    }

    /**
     * Records that the password changed now, and sets when it expires.
     */
    public function markChanged(HasPasswordRenewalInterface $user, ?\DateTimeImmutable $now = null): void
    {
        $now ??= new \DateTimeImmutable();

        $user->setPasswordChangedAt($now);
        $user->setPasswordExpiresAt($this->expiryPolicy->calculateExpiresAt($now));
    }

    /**
     * Records the notification of the email that asks the user to renew its password: null when the app records none. It
     * does not flush: the request is dispatched once saved.
     */
    public function recordRenewalRequest(HasPasswordRenewalInterface&UserInterface $user, ?\DateTimeImmutable $now = null): ?NotificationInterface
    {
        return $this->notificationManager?->recordWhenConfigured(
            $user,
            NotificationTypeEnum::PasswordRenewal,
            NotificationChannelEnum::Email,
            $user->getPasswordExpiresAt()?->format(\DateTimeInterface::ATOM),
            $now,
        );
    }

    /**
     * Dispatches PasswordRenewalRequestedEvent, for the app to tell the user: to call once the renewal is saved.
     */
    public function dispatchRenewalRequest(HasPasswordRenewalInterface&UserInterface $user, ?NotificationInterface $notification, string $locale, ?string $renewalUrl): void
    {
        $this->dispatcher->dispatch(new PasswordRenewalRequestedEvent($user, $locale, $renewalUrl, $notification));
    }

    /**
     * The users whose password is about to expire, a batch at a time: within the warning period, or before the date of a
     * forced renewal.
     *
     * @return list<HasPasswordRenewalInterface>
     */
    public function findExpiring(int $offset, int $limit, ?\DateTimeImmutable $now = null): array
    {
        $now ??= new \DateTimeImmutable();
        $queryBuilder = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from($this->secUserClass, 'u')
            ->where('u.passwordExpiresAt > :now')
            ->orderBy('u.passwordExpiresAt')
            ->setFirstResult($offset)
            ->setMaxResults($limit)
            ->setParameter('now', $now)
            ->setParameter('forced', PasswordRenewal::PLACE_RENEWAL_FORCED);

        $warnedUntil = $this->expiryPolicy->calculateWarnedUntil($now);
        if (null === $warnedUntil) {
            $queryBuilder->andWhere('u.passwordRenewalState = :forced');
        } else {
            $queryBuilder
                ->andWhere('u.passwordRenewalState = :forced OR (u.passwordRenewalState = :valid AND u.passwordExpiresAt <= :warnedUntil)')
                ->setParameter('valid', PasswordRenewal::PLACE_VALID)
                ->setParameter('warnedUntil', $warnedUntil);
        }

        /** @var list<HasPasswordRenewalInterface> $users */
        $users = $queryBuilder->getQuery()->getResult();

        return $users;
    }

    /**
     * Records the warning of the expiry for each user of a batch who was not warned of that expiry yet. It does not
     * flush: the warnings are dispatched once saved, so that each notification has its identifier.
     */
    public function recordExpiryWarnings(int $offset, int $limit, ?\DateTimeImmutable $now = null): PasswordExpiryWarnings
    {
        $notificationManager = $this->notificationManager ?? throw new \LogicException('Warning of an expiry needs the NotificationManager.');
        $users               = $this->findExpiring($offset, $limit, $now);
        $warnings            = [];

        foreach ($users as $user) {
            $reference = $user->getPasswordExpiresAt()?->format(\DateTimeInterface::ATOM);

            if ( ! $user instanceof UserInterface || $notificationManager->wasRecorded($user, NotificationTypeEnum::PasswordExpiryWarning, $reference)) {
                continue;
            }

            $notification = $notificationManager->record($user, NotificationTypeEnum::PasswordExpiryWarning, NotificationChannelEnum::Email, $reference, $now);
            $warnings[]   = ['user' => $user, 'notification' => $notification];
        }

        return new PasswordExpiryWarnings($warnings, \count($users));
    }

    /**
     * Dispatches PasswordExpiryWarningEvent for each warning, for the app to send it.
     */
    public function dispatchExpiryWarnings(PasswordExpiryWarnings $warnings, string $locale, ?string $renewalUrl): void
    {
        foreach ($warnings->warnings as $warning) {
            $this->dispatcher->dispatch(new PasswordExpiryWarningEvent($warning['user'], $warning['notification'], $locale, $renewalUrl));
        }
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
     * The user has a new password, whatever the way it got it (the renewal or a reset): it is valid again. Its new expiry
     * is set when the new password is hashed.
     */
    public function markRenewed(HasPasswordRenewalInterface $user): void
    {
        if ($this->canRenew($user)) {
            $this->passwordRenewal->apply($user, PasswordRenewal::TRANSITION_RENEW);
        }
    }

    /**
     * @return list<HasPasswordRenewalInterface>
     */
    private function findByState(string $operator, string $state): array
    {
        /** @var list<HasPasswordRenewalInterface> $users */
        $users = $this->entityManager->createQueryBuilder()
            ->select('u')
            ->from($this->secUserClass, 'u')
            ->where('u.passwordRenewalState ' . $operator . ' :state')
            ->setParameter('state', $state)
            ->getQuery()
            ->getResult();

        return $users;
    }
}
