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

use Symfony\Bridge\Twig\Mime\TemplatedEmail;

/**
 * Builds the email that asks to confirm an address, without sending it: the app sends it the way it sends its emails.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.email_confirmation` configures.
 *
 * @psalm-api
 */
final class EmailConfirmationEmailFactory extends AbstractEmailFactory
{
    /**
     * @param string $email           The address to confirm
     * @param string $confirmationUrl The page of the app that receives the token
     */
    public function create(string $email, string $confirmationUrl, string $locale = 'en'): TemplatedEmail
    {
        return $this->build($email, ['url' => $confirmationUrl], $locale);
    }

    #[\Override]
    protected function getTranslationKey(): string
    {
        return 'email_confirmation';
    }
}
