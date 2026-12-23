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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Writes the email that warns a user its password is about to expire: when it expires and where to renew it, in the
 * locale asked, with no sender. It names its notification in a header, so that the bundle marks it sent or failed once
 * the mailer is done.
 *
 * @psalm-api
 */
final class PasswordExpiryWarningEmailFactory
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
    public function create(HasPasswordRenewalInterface $user, NotificationInterface $notification, string $email, string $locale = 'en', ?string $renewalUrl = null): TemplatedEmail
    {
        if (null === $this->textTemplate && null === $this->htmlTemplate) {
            throw new \LogicException('The email of the warning needs a text template, an HTML one, or both.');
        }

        $subject = null === $this->translator ? 'password_expiry_warning.subject' : $this->translator->trans('password_expiry_warning.subject', [], self::TRANSLATION_DOMAIN, $locale);

        $message = (new TemplatedEmail())
            ->to($email)
            ->subject($subject)
            ->context([
                'expires_at' => $user->getPasswordExpiresAt()?->format(\DateTimeInterface::ATOM),
                'url'        => $renewalUrl,
                'locale'     => $locale,
            ])
            ->locale($locale);

        $id = $notification->getId();
        if (null !== $id) {
            $message->getHeaders()->addTextHeader(NotificationInterface::EMAIL_HEADER, (string) $id);
        }

        if (null !== $this->textTemplate) {
            $message->textTemplate($this->textTemplate);
        }

        if (null !== $this->htmlTemplate) {
            $message->htmlTemplate($this->htmlTemplate);
        }

        return $message;
    }
}
