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

namespace SerendipityHQ\Bundle\UsersBundle\Form;

use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordManager;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\RequestedPasswordReset;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * The password reset of an app whose pages are Symfony forms, which keep the request and the token in the session: it
 * reads the forms, writes the session, and leaves the reset to `PasswordManager`. An API calls the manager alone.
 *
 * @psalm-api
 */
final class PasswordResetFormHandler
{
    public function __construct(
        private readonly PasswordManager $passwordManager,
        private readonly PasswordResetHelper $passwordResetHelper,
        private readonly string $secUserProperty,
    ) {}

    /**
     * Asks for a reset from the form of the request, and lets the "check your email" page open. Null when no user has
     * the identifier the form holds, or the token could not be created. The app saves, then passes what it returns to
     * `PasswordManager::dispatchRequestedReset()`.
     */
    public function handleResetRequest(FormInterface $form): ?RequestedPasswordReset
    {
        $userIdentifier = $form->get($this->secUserProperty)->getData();

        $reset          = \is_string($userIdentifier) ? $this->passwordManager->requestReset($userIdentifier) : null;

        if (null === $reset) {
            return null;
        }

        // Marks that the current user is allowed to see the user_password_reset_check_email page.
        $this->passwordResetHelper->allowAccessToPageCheckYourEmail();

        return $reset;
    }

    /**
     * Sets the password the form of the reset holds, and cleans the session: the flush hashes the password. A token
     * unknown, expired or not valid throws a `PasswordResetException`.
     */
    public function handleReset(string $publicToken, FormInterface $form): HasPlainPasswordInterface&UserInterface
    {
        /** @var string $plainPassword */
        $plainPassword = $form->get(HasPlainPasswordInterface::FIELD_PLAIN_PASSWORD)->getData();
        $user          = $this->passwordManager->resetPassword($publicToken, $plainPassword);

        $this->passwordResetHelper->cleanSessionAfterReset();

        return $user;
    }
}
