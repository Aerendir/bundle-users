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
use Symfony\Bridge\Twig\Mime\TemplatedEmail;

/**
 * Builds the email that carries the link of a password reset, without sending it: the app sends it the way it sends its
 * emails, usually from a listener of `PasswordResetTokenCreatedEvent`.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.password` configures.
 *
 * @psalm-api
 */
final class PasswordResetEmailFactory extends AbstractEmailFactory
{
    /**
     * @param string                     $email        The address of the user who asked for the reset
     * @param string                     $resetUrl     The page of the app that receives the token
     * @param \DateTimeInterface         $expiresAt    When the link stops working
     * @param NotificationInterface|null $notification The notification of the event, named in the email so that it is marked sent or failed
     */
    public function create(string $email, string $resetUrl, \DateTimeInterface $expiresAt, string $locale = 'en', ?NotificationInterface $notification = null): TemplatedEmail
    {
        return $this->build($email, ['url' => $resetUrl, 'expires_at' => $expiresAt->format(\DateTimeInterface::ATOM)], $locale, $notification);
    }

    #[\Override]
    protected function getTranslationKey(): string
    {
        return 'password_reset';
    }
}
