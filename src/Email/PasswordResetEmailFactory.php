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
 * Builds the email that carries the link of a password reset, without sending it: the app sends it the way it sends its
 * emails, usually from a listener of `PasswordResetTokenCreatedEvent`.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.password` configures.
 *
 * @psalm-api
 */
final class PasswordResetEmailFactory
{
    public const TRANSLATION_DOMAIN = 'shq_users';

    public function __construct(
        private readonly ?TranslatorInterface $translator,
        private readonly ?string $textTemplate,
        private readonly ?string $htmlTemplate,
    ) {}

    /**
     * @param string             $email     The address of the user who asked for the reset
     * @param string             $resetUrl  The page of the app that receives the token
     * @param \DateTimeInterface $expiresAt When the link stops working
     */
    public function create(string $email, string $resetUrl, \DateTimeInterface $expiresAt, string $locale = 'en'): TemplatedEmail
    {
        if (null === $this->textTemplate && null === $this->htmlTemplate) {
            throw new \LogicException('The password reset email needs a text template, an HTML one, or both.');
        }

        $subject = null === $this->translator ? 'password_reset.subject' : $this->translator->trans('password_reset.subject', [], self::TRANSLATION_DOMAIN, $locale);

        $message = (new TemplatedEmail())
            ->to($email)
            ->subject($subject)
            ->context([
                'url'        => $resetUrl,
                'expires_at' => $expiresAt->format(\DateTimeInterface::ATOM),
                'locale'     => $locale,
            ])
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
