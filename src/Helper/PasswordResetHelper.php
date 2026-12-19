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
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

final class PasswordResetHelper
{
    public const RESET_PASSWORD_1_CHECK_EMAIL  = 'reset_password_1_check_email';
    public const RESET_PASSWORD_2_PUBLIC_TOKEN = 'reset_password_2_public_token';

    /** @var int The default life time of a token (in seconds): `shq_users.password.reset_request.token_lifetime` changes it */
    public const RESET_TOKEN_LIFETIME = 3600;

    private SessionInterface $session;

    public function __construct(
        private readonly TokenGenerator $passwordResetTokenGenerator,
        RequestStack $requestStack,
        private readonly int $tokenLifetime = self::RESET_TOKEN_LIFETIME,
    ) {
        try {
            $this->session = $requestStack->getSession();
        } catch (\Throwable) {
        }
    }

    /**
     * How long a reset token is valid, in seconds.
     */
    public function getTokenLifetime(): int
    {
        return $this->tokenLifetime;
    }

    public function getPasswordResetTokenGenerator(): TokenGenerator
    {
        return $this->passwordResetTokenGenerator;
    }

    public function allowAccessToPageCheckYourEmail(): void
    {
        $this->session->set(self::RESET_PASSWORD_1_CHECK_EMAIL, true);
    }

    public function canAccessPageCheckYourEmail(): bool
    {
        return $this->session->has(self::RESET_PASSWORD_1_CHECK_EMAIL);
    }

    public function storeTokenInSession(string $token): void
    {
        $this->session->set(self::RESET_PASSWORD_2_PUBLIC_TOKEN, $token);
    }

    /**
     * The token stored by `storeTokenInSession()`, or null when there is none: the page was opened without a token, the
     * reset is already done, or the session expired.
     */
    public function getTokenFromSession(): ?string
    {
        $token = $this->session->get(self::RESET_PASSWORD_2_PUBLIC_TOKEN);

        return \is_string($token) ? $token : null;
    }

    public function cleanSessionAfterReset(): void
    {
        $this->session->remove(self::RESET_PASSWORD_1_CHECK_EMAIL);
        $this->session->remove(self::RESET_PASSWORD_2_PUBLIC_TOKEN);
    }

    /**
     * Some of the cryptographic strategies were taken from
     * https://paragonie.com/blog/2017/02/split-tokens-token-based-authentication-protocols-without-side-channels.
     */
    public function activateResetToken(PasswordResetTokenInterface $resetToken): PasswordResetTokenPublic
    {
        // @todo use Carbon
        $expiresAt = new \DateTimeImmutable(sprintf('+%d seconds', $this->tokenLifetime));

        $user            = $resetToken->getUser();
        $tokenComponents = $this->passwordResetTokenGenerator->create($user, $expiresAt);

        $resetToken->activate($expiresAt, $tokenComponents->getSelector(), $tokenComponents->getHashedToken());

        // final "public" token is the selector + non-hashed verifier token
        return new PasswordResetTokenPublic(
            $tokenComponents->getPublicToken(),
            $expiresAt,
            $this->tokenLifetime,
        );
    }
}
