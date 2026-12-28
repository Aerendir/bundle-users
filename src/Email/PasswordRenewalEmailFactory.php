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

use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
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
     * @param string                     $email        The address to write to: the app chooses it, as a user can have more than one
     * @param string|null                $renewalUrl   The page of the app where the password is renewed, if any
     * @param NotificationInterface|null $notification The notification of the event, named in the email so that it is marked sent or failed
     */
    public function create(HasPasswordRenewalInterface $user, string $email, string $locale = 'en', ?string $renewalUrl = null, ?NotificationInterface $notification = null): TemplatedEmail
    {
        $expiresAt = $user->getPasswordExpiresAt();
        $now       = new \DateTimeImmutable();

        // Only a renewal forced for a later date leaves the user time to log in: once the password expired, there is no
        // deadline to tell.
        $deadline = null !== $expiresAt && $expiresAt > $now ? $expiresAt : null;

        $context = [
            'reason'   => $user->getPasswordRenewalState(),
            'deadline' => $deadline?->format(\DateTimeInterface::ATOM),
            'url'      => $renewalUrl,
        ];

        return $this->build($email, $context, $locale, $notification);
    }

    #[\Override]
    protected function getTranslationKey(): string
    {
        return 'password_renewal';
    }
}
