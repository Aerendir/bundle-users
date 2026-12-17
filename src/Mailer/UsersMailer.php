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

namespace SerendipityHQ\Bundle\UsersBundle\Mailer;

use SerendipityHQ\Bundle\UsersBundle\Exception\MailerSenderNotConfigured;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends the emails of the bundle: plain text, from a Twig template the configuration can replace, in the locale asked.
 *
 * @internal
 *
 * @psalm-api
 */
final class UsersMailer
{
    public const TRANSLATION_DOMAIN = 'shq_users';

    public function __construct(
        private readonly ?MailerInterface $mailer,
        private readonly ?TranslatorInterface $translator,
        private readonly ?string $from,
    ) {}

    /**
     * @param array<string, mixed> $context
     */
    public function send(string $to, string $subjectKey, string $template, array $context, string $locale): void
    {
        if (null === $this->mailer) {
            throw new \LogicException('Install and configure symfony/mailer to let the bundle send its emails.');
        }

        if (null === $this->from || '' === $this->from) {
            throw new MailerSenderNotConfigured();
        }

        $subject = null === $this->translator ? $subjectKey : $this->translator->trans($subjectKey, [], self::TRANSLATION_DOMAIN, $locale);

        $email = (new TemplatedEmail())
            ->from(Address::create($this->from))
            ->to($to)
            ->subject($subject)
            ->textTemplate($template)
            ->context(array_merge($context, ['locale' => $locale]))
            ->locale($locale);

        $this->mailer->send($email);
    }
}
