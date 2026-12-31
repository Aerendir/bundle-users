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

namespace SerendipityHQ\Bundle\UsersBundle\Manager;

use Doctrine\ORM\EntityManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Event\EmailConfirmationRequestedEvent;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationChannelEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTypeEnum;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\RequestedEmailConfirmation;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenGeneratorInterface;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidatorInterface;
use SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Workflow\WorkflowInterface;

/**
 * Creates the token of an email confirmation and applies the transition of the state machine: the app builds the link and
 * sends it, for example with `EmailConfirmationEmailFactory`.
 *
 * It does not flush: whoever handles the input (a controller, a command) saves the user.
 *
 * @psalm-api
 */
final class EmailConfirmationManager
{
    /**
     * @param class-string $secUserClass
     */
    public function __construct(
        private readonly WorkflowInterface $emailConfirmation,
        private readonly TokenGeneratorInterface $tokenGenerator,
        private readonly TokenEncoder $tokenEncoder,
        private readonly TokenValidatorInterface $tokenValidator,
        private readonly EntityManagerInterface $entityManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly string $secUserClass,
        private readonly string $secUserProperty,
        private readonly string $lifespan,
        private readonly ?NotificationManager $notificationManager = null,
    ) {}

    /**
     * Asks the user to confirm an email: creates the token and records the notification of its email.
     *
     * It sends nothing: the app saves, then calls `dispatchRequestedConfirmation()`. An email that left before would name
     * a notification that does not exist yet, or write to a user the app failed to save.
     *
     * @param string $email The email to confirm: the app chooses it, as a user can have more than one
     */
    public function requestConfirmation(HasEmailConfirmationInterface&UserInterface $user, string $email, ?\DateTimeImmutable $now = null): RequestedEmailConfirmation
    {
        $token        = $this->createToken($user, $email, $now);
        $notification = $this->notificationManager?->recordWhenConfigured($user, NotificationTypeEnum::EmailConfirmation, NotificationChannelEnum::Email, $email, $now);

        return new RequestedEmailConfirmation($token, $email, $notification);
    }

    /**
     * Dispatches `EmailConfirmationRequestedEvent`, whose listener sends the link: to call once the app saved.
     */
    public function dispatchRequestedConfirmation(RequestedEmailConfirmation $confirmation): void
    {
        $this->eventDispatcher->dispatch(new EmailConfirmationRequestedEvent($confirmation->token, $confirmation->email, $confirmation->notification));
    }

    /**
     * Creates the token alone, for the app that tells the user in a way of its own: nothing is recorded.
     *
     * @param string $email The email to confirm: the app chooses it, as a user can have more than one
     */
    public function createToken(HasEmailConfirmationInterface $user, string $email, ?\DateTimeImmutable $now = null): string
    {
        $now ??= new \DateTimeImmutable();

        $expiresAt = $now->modify($this->lifespan);

        $token = $this->tokenGenerator->create($user, $email, $expiresAt);

        return $this->tokenEncoder->encode($token);
    }

    /**
     * Reads a token without checking it: for example, the email it confirms, for the app to check it still belongs to
     * its user.
     */
    public function readToken(string $token): EmailConfirmationTokenInterface
    {
        return $this->tokenEncoder->decode($token);
    }

    public function canConfirm(HasEmailConfirmationInterface $user): bool
    {
        return $this->emailConfirmation->can($user, EmailConfirmation::TRANSITION_CONFIRM);
    }

    /**
     * Confirms the email without a token: for the app that has its own proof of it.
     */
    public function confirm(HasEmailConfirmationInterface $user): void
    {
        $this->emailConfirmation->apply($user, EmailConfirmation::TRANSITION_CONFIRM);
    }

    /**
     * Finds the user of the token, checks it and confirms its email.
     */
    public function confirmWithToken(string $token, ?\DateTimeImmutable $now = null): HasEmailConfirmationInterface
    {
        $decoded = $this->tokenEncoder->decode($token);
        if ($decoded->isExpired($now ?? new \DateTimeImmutable())) {
            throw new EmailConfirmationTokenExpired('The token of the email confirmation is expired.');
        }

        $user = $this->entityManager->getRepository($this->secUserClass)->findOneBy([$this->secUserProperty => $decoded->getUnique()]);

        if ( ! $user instanceof HasEmailConfirmationInterface || false === $this->canConfirm($user)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }

        $this->tokenValidator->validate($user, $decoded);
        $this->confirm($user);

        return $user;
    }
}
