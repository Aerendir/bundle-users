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
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * What the factories of every email share: the subject in the locale asked, the templates the configuration sets, and the
 * notification the email carries.
 *
 * @psalm-api
 */
abstract class AbstractEmailFactory
{
    public const TRANSLATION_DOMAIN = 'shq_users';

    public function __construct(
        private readonly ?TranslatorInterface $translator,
        private readonly ?string $textTemplate,
        private readonly ?string $htmlTemplate,
    ) {}

    /**
     * The key of the email in the translations, as "password_reset": its subject is `password_reset.subject`.
     */
    abstract protected function getTranslationKey(): string;

    /**
     * @param array<string, mixed>       $context      What the templates receive, beside the locale
     * @param NotificationInterface|null $notification Named in the email, so that it is marked sent or failed once the mailer is done
     */
    protected function build(string $email, array $context, string $locale, ?NotificationInterface $notification = null): TemplatedEmail
    {
        if (null === $this->textTemplate && null === $this->htmlTemplate) {
            throw new \LogicException(sprintf('The email "%s" needs a text template, an HTML one, or both.', $this->getTranslationKey()));
        }

        $subjectKey = $this->getTranslationKey() . '.subject';
        $subject    = null === $this->translator ? $subjectKey : $this->translator->trans($subjectKey, [], self::TRANSLATION_DOMAIN, $locale);

        $message = (new TemplatedEmail())
            ->to($email)
            ->subject($subject)
            ->context([...$context, 'locale' => $locale])
            ->locale($locale);

        // Without an identifier the notification is not saved yet: there is nothing to name.
        $notificationId = $notification?->getId();
        if (null !== $notificationId) {
            $message->getHeaders()->addTextHeader(NotificationInterface::EMAIL_HEADER, (string) $notificationId);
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
