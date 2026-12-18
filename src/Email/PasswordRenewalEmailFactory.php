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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Builds the email that asks a user to renew its password, without sending it: the app sends it the way it sends its
 * emails.
 *
 * It is optional: the bundle registers it only when symfony/twig-bridge and symfony/mime are installed. The email has
 * no sender: the app sets it. Its text and HTML parts come from the templates `shq_users.password` configures.
 *
 * @psalm-api
 */
final class PasswordRenewalEmailFactory
{
    public const TRANSLATION_DOMAIN = 'shq_users';

    public function __construct(
        private readonly ?TranslatorInterface $translator,
        private readonly ?string $textTemplate,
        private readonly ?string $htmlTemplate,
    ) {}

    /**
     * @param string      $email      The address to write to: the app chooses it, as a user can have more than one
     * @param string|null $renewalUrl The page of the app where the password is renewed, if any
     */
    public function create(HasPasswordRenewalInterface $user, string $email, string $locale = 'en', ?string $renewalUrl = null): TemplatedEmail
    {
        if (null === $this->textTemplate && null === $this->htmlTemplate) {
            throw new \LogicException('The renewal email needs a text template, an HTML one, or both.');
        }

        $subject  = null === $this->translator ? 'password_renewal.subject' : $this->translator->trans('password_renewal.subject', [], self::TRANSLATION_DOMAIN, $locale);
        $deadline = $user->getPasswordRenewalDeadline();

        $message = (new TemplatedEmail())
            ->to($email)
            ->subject($subject)
            ->context([
                'reason'   => $user->getPasswordRenewalState(),
                'deadline' => $deadline?->format(\DateTimeInterface::ATOM),
                'url'      => $renewalUrl,
                'locale'   => $locale,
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
