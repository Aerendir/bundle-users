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
use SerendipityHQ\Bundle\UsersBundle\Exception\UserClassMustImplementHasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordHelper;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Repository\PasswordResetTokenRepository;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenValidatorInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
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
        private readonly ?Security $security = null,
        private readonly ?string $signInFirewall = null,
        private readonly ?string $signInAuthenticator = null,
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

    /**
     * Asks for a reset from the form of the request, and lets the "check your email" page open: for the apps whose
     * pages keep the request in the session. An API asks with `requestReset()`.
     */
    public function handleResetRequest(FormInterface $form): bool
    {
        $userIdentifier = $form->get($this->secUserProperty)->getData();

        if ( ! \is_string($userIdentifier) || false === $this->requestReset($userIdentifier)) {
            return false;
        }

        // Marks that the current user is allowed to see the user_password_reset_check_email page.
        $this->getPasswordResetHelper()->allowAccessToPageCheckYourEmail();

        return true;
    }

    /**
     * Asks for a reset of the password of the user with this identifier: creates the token and dispatches
     * `PasswordResetTokenCreatedEvent`, whose listener sends the link. False when no user has that identifier, or the
     * token could not be created. It touches no session and needs no form, so an API can call it.
     */
    public function requestReset(string $userIdentifier): bool
    {
        $user = $this->entityManager->getRepository($this->secUserClass)->findOneBy([$this->secUserProperty => $userIdentifier]);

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
        $publicToken = $this->passwordResetTokenEncoder->encode($publicResetToken);
        $expiresAt   = $resetToken->getExpiresAt();
        $lifetime    = $this->passwordResetHelper->getTokenLifetime();
        $event       = new PasswordResetTokenCreatedEvent($user, $publicToken, $expiresAt, $lifetime);
        $this->eventDispatcher->dispatch($event);

        return true;
    }

    /**
     * Sets the password from the form of the reset, and cleans the session: for the apps whose pages keep the token in
     * the session. An API resets with `resetPassword()`.
     */
    public function handleReset(string $publicToken, HasPlainPasswordInterface $user, FormInterface $form): void
    {
        $this->getPasswordResetHelper()->cleanSessionAfterReset();

        /** @var string $plainPassword */
        $plainPassword = $form->get(HasPlainPasswordInterface::FIELD_PLAIN_PASSWORD)->getData();
        $this->setNewPassword($publicToken, $user, $plainPassword);
    }

    /**
     * Sets the new password of the user the token was created for, and deletes the token: the flush hashes the
     * password. It touches no session and needs no form, so an API can call it.
     */
    public function resetPassword(string $publicToken, string $plainPassword): HasPlainPasswordInterface&UserInterface
    {
        $user = $this->findUserByPublicToken($publicToken);

        if ( ! $user instanceof HasPlainPasswordInterface) {
            throw new UserClassMustImplementHasPlainPasswordInterface($user);
        }

        $this->setNewPassword($publicToken, $user, $plainPassword);

        return $user;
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

    /**
     * Signs in the user whose password was just reset, when `password.reset_request.sign_in` is enabled: through the
     * firewall it names, whose authenticator answers as at any sign-in — a JWT, a redirect. Null when the user signs in
     * with the new password instead, the default, or when the authenticator answers nothing.
     */
    public function signInAfterReset(UserInterface $user): ?Response
    {
        if (null === $this->signInFirewall || null === $this->security) {
            return null;
        }

        return $this->security->login($user, $this->signInAuthenticator, $this->signInFirewall);
    }

    private function setNewPassword(string $publicToken, HasPlainPasswordInterface $user, string $plainPassword): void
    {
        // A password reset token should be used only once, remove it.
        $this->deleteUsedToken($publicToken);

        $user->setPlainPassword($plainPassword);

        // A new password is a valid one, even when the user was asked to renew it.
        if (null !== $this->passwordRenewalManager && $user instanceof HasPasswordRenewalInterface) {
            $this->passwordRenewalManager->markRenewed($user);
        }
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
