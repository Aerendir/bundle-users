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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Builds the email that asks to confirm an address, without sending it: the app sends it the way it sends its emails.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.email_confirmation` configures.
 *
 * @psalm-api
 */
final class EmailConfirmationEmailFactory
{
    public const TRANSLATION_DOMAIN = 'shq_users';

    public function __construct(
        private readonly ?TranslatorInterface $translator,
        private readonly ?string $textTemplate,
        private readonly ?string $htmlTemplate,
    ) {}

    /**
     * @param string $email           The address to confirm
     * @param string $confirmationUrl The page of the app that receives the token
     */
    public function create(string $email, string $confirmationUrl, string $locale = 'en'): TemplatedEmail
    {
        if (null === $this->textTemplate && null === $this->htmlTemplate) {
            throw new \LogicException('The confirmation email needs a text template, an HTML one, or both.');
        }

        $subject = null === $this->translator ? 'email_confirmation.subject' : $this->translator->trans('email_confirmation.subject', [], self::TRANSLATION_DOMAIN, $locale);

        $message = (new TemplatedEmail())
            ->to($email)
            ->subject($subject)
            ->context(['url' => $confirmationUrl, 'locale' => $locale])
            ->locale($locale);

        if (null !== $this->textTemplate) {
            $message->textTemplate($this->textTemplate);
        }

        if (null !== $this->htmlTemplate) {
            $message->htmlTemplate($this->htmlTemplate);
        }

        return $message;
    }
}
