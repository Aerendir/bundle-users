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

namespace SerendipityHQ\Bundle\UsersBundle\Email;

use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPasswordRenewalInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

/**
 * Builds the email that asks a user to renew its password, without sending it: the app sends it the way it sends its
 * emails.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.password` configures.
 *
 * @psalm-api
 */
final class PasswordRenewalEmailFactory extends AbstractEmailFactory
{
    /**
     * @param string      $email      The address to write to: the app chooses it, as a user can have more than one
     * @param string|null $renewalUrl The page of the app where the password is renewed, if any
     */
    public function create(HasPasswordRenewalInterface $user, string $email, string $locale = 'en', ?string $renewalUrl = null): TemplatedEmail
    {
        $context = [
            'reason'   => $user->getPasswordRenewalState(),
            'deadline' => $user->getPasswordExpiresAt()?->format(\DateTimeInterface::ATOM),
            'url'      => $renewalUrl,
        ];

        return $this->build($email, $context, $locale);
    }

    #[\Override]
    protected function getTranslationKey(): string
    {
        return 'password_renewal';
    }
}
