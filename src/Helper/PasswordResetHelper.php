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

use SerendipityHQ\Bundle\UsersBundle\Model\PasswordResetTokenPublic;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\PasswordResetTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGeneratorInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class PasswordResetHelper
{
    /**
     * The key of the session that lets the user see the page that says to check the email: written when a reset is
     * requested (`allowAccessToPageCheckYourEmail()`), read by that page (`canAccessPageCheckYourEmail()`), removed once
     * the password is reset.
     */
    public const SESSION_CHECK_EMAIL_ALLOWED = 'shq_users.password_reset.check_email_allowed';

    /**
     * The key of the session that keeps the token of the link: written when the user opens the link
     * (`storeTokenInSession()`), so that the token leaves the URL, read by the page that resets the password
     * (`getTokenFromSession()`), removed once the password is reset.
     */
    public const SESSION_PUBLIC_TOKEN = 'shq_users.password_reset.public_token';

    private SessionInterface $session;

    public function __construct(
        private readonly TokenGeneratorInterface $passwordResetTokenGenerator,
        RequestStack $requestStack,
        private readonly PasswordResetPolicy $resetPolicy = new PasswordResetPolicy(),
    ) {
        try {
            $this->session = $requestStack->getSession();
        } catch (\Throwable) {
        }
    }

    public function getPasswordResetTokenGenerator(): TokenGeneratorInterface
    {
        return $this->passwordResetTokenGenerator;
    }

    public function allowAccessToPageCheckYourEmail(): void
    {
        $this->session->set(self::SESSION_CHECK_EMAIL_ALLOWED, true);
    }

    public function canAccessPageCheckYourEmail(): bool
    {
        return $this->session->has(self::SESSION_CHECK_EMAIL_ALLOWED);
    }

    public function storeTokenInSession(string $token): void
    {
        $this->session->set(self::SESSION_PUBLIC_TOKEN, $token);
    }

    /**
     * The token stored by `storeTokenInSession()`, or null when there is none: the page was opened without a token, the
     * reset is already done, or the session expired.
     */
    public function getTokenFromSession(): ?string
    {
        $token = $this->session->get(self::SESSION_PUBLIC_TOKEN);

        return \is_string($token) ? $token : null;
    }

    public function cleanSessionAfterReset(): void
    {
        $this->session->remove(self::SESSION_CHECK_EMAIL_ALLOWED);
        $this->session->remove(self::SESSION_PUBLIC_TOKEN);
    }

    /**
     * Activates the stored token for the lifetime the policy gives it, and returns the part of it that travels in the link.
     */
    public function activateResetToken(PasswordResetTokenInterface $resetToken): PasswordResetTokenPublic
    {
        $expiresAt = $this->resetPolicy->calculateTokenExpiresAt(new \DateTimeImmutable());

        return $this->passwordResetTokenGenerator->create($resetToken, $expiresAt);
    }
}
