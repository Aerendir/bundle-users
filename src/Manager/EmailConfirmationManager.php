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
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenExpired;
use SerendipityHQ\Bundle\UsersBundle\Exception\EmailConfirmationTokenInvalid;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasEmailConfirmationInterface;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\EmailConfirmationTokenDecoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\EmailConfirmationTokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation;
use Symfony\Component\PropertyAccess\PropertyAccessorInterface;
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
        private readonly EmailConfirmationTokenGenerator $tokenGenerator,
        private readonly EmailConfirmationTokenDecoder $tokenDecoder,
        private readonly EntityManagerInterface $entityManager,
        private readonly PropertyAccessorInterface $propertyAccessor,
        private readonly string $secUserClass,
        private readonly string $secUserProperty,
        private readonly string $lifespan,
    ) {}

    /**
     * @param string $email The email to confirm: the app chooses it, as a user can have more than one
     */
    public function createToken(HasEmailConfirmationInterface $user, string $email, ?\DateTimeImmutable $now = null): string
    {
        $now ??= new \DateTimeImmutable();

        return $this->tokenGenerator->create($this->readUnique($user), $email, $user->getEmailConfirmationState(), $now->modify($this->lifespan));
    }

    /**
     * Reads a token without checking it: for example, the email it confirms, for the app to check it still belongs to
     * its user.
     */
    public function readToken(string $token): EmailConfirmationToken
    {
        return $this->tokenDecoder->decode($token);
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
        $decoded = $this->tokenDecoder->decode($token);
        if ($decoded->isExpired($now ?? new \DateTimeImmutable())) {
            throw new EmailConfirmationTokenExpired('The token of the email confirmation is expired.');
        }

        $user = $this->entityManager->getRepository($this->secUserClass)->findOneBy([$this->secUserProperty => $decoded->getUnique()]);

        if ( ! $user instanceof HasEmailConfirmationInterface || false === $this->canConfirm($user)) {
            throw new EmailConfirmationTokenInvalid('The token of the email confirmation is not valid.');
        }

        $this->tokenGenerator->verify($decoded, $user->getEmailConfirmationState());
        $this->confirm($user);

        return $user;
    }

    private function readUnique(HasEmailConfirmationInterface $user): string
    {
        return $this->readString($user, $this->secUserProperty);
    }

    private function readString(HasEmailConfirmationInterface $user, string $property): string
    {
        $value = $this->propertyAccessor->getValue($user, $property);

        if ( ! is_string($value) && ! $value instanceof \Stringable) {
            throw new \LogicException(sprintf('The property "%s" of the user must be a string or a Stringable.', $property));
        }

        return (string) $value;
    }
}
