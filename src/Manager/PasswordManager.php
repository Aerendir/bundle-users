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

use Carbon\Carbon;
use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordResetTokenCreatedEvent;
use SerendipityHQ\Bundle\UsersBundle\Event\PasswordResetTokenCreationFailedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetException;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenClassMustImplementPasswordResetTokenInterfaceInterface;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenClassNotImplemented;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenException;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenTooMuchFastRequests;
use SerendipityHQ\Bundle\UsersBundle\Exception\PasswordResetTokenTooMuchStillActive;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordHelper;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Repository\PasswordResetTokenRepository;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenValidatorInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final class PasswordManager
{
    private readonly ?PasswordResetTokenRepository $passwordResetTokenRepository;

    public function __construct(
        private readonly int $passResetThrottlingMaxActiveTokens,
        private readonly int $passResetThrottlingMinTimeBetweenTokens,
        private readonly int $passResetLifespanAmountOf,
        private readonly string $passResetLifespanUnit,
        private readonly string $secUserClass,
        private readonly string $secUserProperty,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly PasswordHelper $passwordHelper,
        private readonly PasswordResetHelper $passwordResetHelper,
        private readonly TokenEncoder $passwordResetTokenEncoder,
        private readonly TokenValidatorInterface $passwordResetTokenValidator,
        private readonly ?string $passResetTokenClass,
        private readonly ?PasswordRenewalManager $passwordRenewalManager = null,
    ) {
        // Only load the repository if the reset password feature is activated,
        // That means, the entity class that represents the token is implemented.
        $passwordResetTokenRepository = null;
        if (null !== $this->passResetTokenClass && \class_exists($this->passResetTokenClass)) {
            $passwordResetTokenRepository = $entityManager->getRepository($this->passResetTokenClass);
            if ( ! $passwordResetTokenRepository instanceof PasswordResetTokenRepository) {
                throw new PasswordResetTokenException('Wrong PasswordResetTokenRepository.');
            }
        }

        $this->passwordResetTokenRepository = $passwordResetTokenRepository;
    }

    public function getPasswordHelper(): PasswordHelper
    {
        return $this->passwordHelper;
    }

    public function getPasswordResetHelper(): PasswordResetHelper
    {
        return $this->passwordResetHelper;
    }

    public function handleResetRequest(FormInterface $form): bool
    {
        $userPropertyValue = $form->get($this->secUserProperty)->getData();
        $user              = $this->entityManager->getRepository($this->secUserClass)->findOneBy([$this->secUserProperty => $userPropertyValue]);

        if ( ! $user instanceof UserInterface) {
            return false;
        }

        $this->checkThrottling($user);

        if (null === $this->passResetTokenClass || false === \class_exists($this->passResetTokenClass)) {
            throw new PasswordResetTokenClassNotImplemented($this->passResetTokenClass);
        }

        if (false === \is_a($this->passResetTokenClass, PasswordResetTokenInterface::class, true)) {
            throw new PasswordResetTokenClassMustImplementPasswordResetTokenInterfaceInterface($this->passResetTokenClass);
        }

        /** @var PasswordResetTokenInterface $resetToken */
        $resetToken = new $this->passResetTokenClass($user);

        try {
            $publicResetToken = $this->passwordResetHelper->activateResetToken($resetToken);
        } catch (PasswordResetException $passwordResetException) {
            $event = new PasswordResetTokenCreationFailedEvent($passwordResetException);
            $this->eventDispatcher->dispatch($event);

            return false;
        }

        $this->entityManager->persist($resetToken);
        // Marks that the current user is allowed to see the user_password_reset_check_email page.
        $this->getPasswordResetHelper()->allowAccessToPageCheckYourEmail();
        $publicToken = $this->passwordResetTokenEncoder->encode($publicResetToken);
        $expiresAt   = $resetToken->getExpiresAt();
        $lifetime    = $this->passwordResetHelper->getTokenLifetime();
        $event       = new PasswordResetTokenCreatedEvent($user, $publicToken, $expiresAt, $lifetime);
        $this->eventDispatcher->dispatch($event);

        return true;
    }

    public function handleReset(string $publicToken, HasPlainPasswordInterface $user, FormInterface $form): void
    {
        // A password reset token should be used only once, remove it.
        $this->deleteUsedToken($publicToken);

        // The session is cleaned up after the password has been changed.
        $this->getPasswordResetHelper()->cleanSessionAfterReset();

        $plainPassword = $form->get(HasPlainPasswordInterface::FIELD_PLAIN_PASSWORD)->getData();
        $user->setPlainPassword($plainPassword);

        // A new password is a valid one, even when the user was asked to renew it.
        if (null !== $this->passwordRenewalManager && $user instanceof HasPasswordRenewalInterface) {
            $this->passwordRenewalManager->markRenewed($user);
        }
    }

    public function findUserByPublicToken(string $publicToken): UserInterface
    {
        $token = $this->loadTokenFromPublicOne($publicToken);

        $this->validateToken($publicToken, $token);

        return $token->getUser();
    }

    public function loadTokenFromPublicOne(string $publicToken): PasswordResetTokenInterface
    {
        if ( ! $this->passwordResetTokenRepository instanceof PasswordResetTokenRepository) {
            throw new PasswordResetTokenClassNotImplemented($this->passResetTokenClass);
        }

        $decoded  = $this->passwordResetTokenEncoder->decode($publicToken);
        $selector = $decoded->getSelector();

        $token = $this->passwordResetTokenRepository->findBySelector($selector);

        if ( ! $token instanceof PasswordResetTokenInterface) {
            throw new PasswordResetTokenInvalid('No password reset token is stored with this selector.');
        }

        return $token;
    }

    public function deleteUsedToken(string $publicToken): void
    {
        $token = $this->loadTokenFromPublicOne($publicToken);
        $this->entityManager->remove($token);
    }

    public function validateToken(string $publicToken, PasswordResetTokenInterface $token): void
    {
        if ($token->isExpired()) {
            throw new PasswordResetTokenExpired();
        }

        $decoded = $this->passwordResetTokenEncoder->decode($publicToken);
        $this->passwordResetTokenValidator->validate($token, $decoded);
    }

    public function cleanExpiredTokens(): int
    {
        if ( ! $this->passwordResetTokenRepository instanceof PasswordResetTokenRepository) {
            throw new PasswordResetTokenClassNotImplemented($this->passResetTokenClass);
        }

        return $this->passwordResetTokenRepository->removeExpiredResetPasswordRequests($this->passResetLifespanAmountOf, $this->passResetLifespanUnit);
    }

    public function removeResetToken(PasswordResetTokenInterface $resetToken): void
    {
        $this->entityManager->remove($resetToken);
    }

    private function checkThrottling(UserInterface $user): ?\DateTimeInterface
    {
        if ( ! $this->passwordResetTokenRepository instanceof PasswordResetTokenRepository) {
            throw new PasswordResetTokenClassNotImplemented($this->passResetTokenClass);
        }

        $tokens = $this->passwordResetTokenRepository->getTokensStillValid($user);

        if (null === $tokens) {
            return null;
        }

        if (\count($tokens) >= $this->passResetThrottlingMaxActiveTokens) {
            throw new PasswordResetTokenTooMuchStillActive();
        }

        // The repository returns the tokens from the newest to the oldest: the wait is measured from the newest.
        $lastToken = $tokens[0] ?? null;

        if ( ! $lastToken instanceof PasswordResetTokenInterface) {
            return null;
        }

        $now  = new Carbon();
        // Absolute: Carbon 3 returns a negative difference for a date in the past, Carbon 2 a positive one.
        $diff = $now->diffInSeconds($lastToken->getRequestedAt(), true);

        if ($this->passResetThrottlingMinTimeBetweenTokens > $diff) {
            // Do not specify how much time the user has to wait before
            // the next request to avoid disclosing sensitive information.
            throw new PasswordResetTokenTooMuchFastRequests();
        }

        return null;
    }
}
