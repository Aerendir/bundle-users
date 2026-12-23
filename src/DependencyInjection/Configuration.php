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

namespace SerendipityHQ\Bundle\UsersBundle\DependencyInjection;

use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationToken;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

final class Configuration implements ConfigurationInterface
{
    public const BUNDLE_CONFIG_NAME                                               = 'shq_users';
    public const BUNDLE_CONFIG_PASS                                               = 'password';
    public const BUNDLE_CONFIG_PASS_RESET                                         = 'reset_request';
    public const BUNDLE_CONFIG_PASS_RESET_TOKEN_CLASS                             = 'token_class';
    public const BUNDLE_CONFIG_PASS_RESET_TOKEN_LIFETIME                          = 'token_lifetime';
    public const BUNDLE_CONFIG_PASS_RESET_THROTTLING                              = 'throttling';
    public const BUNDLE_CONFIG_PASS_RESET_THROTTLING_MAX_ACTIVE_TOKENS            = 'max_active_tokens';
    public const BUNDLE_CONFIG_PASS_RESET_THROTTLING_MIN_TIME_BETWEEN_TOKENS      = 'min_time_between_tokens';
    public const BUNDLE_CONFIG_PASS_RESET_LIFESPAN                                = 'lifespan';
    public const BUNDLE_CONFIG_PASS_RESET_LIFESPAN_AMOUNT_OF                      = 'amount_of';
    public const BUNDLE_CONFIG_PASS_RESET_LIFESPAN_UNIT                           = 'unit';
    public const BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN                            = 'then_sign_in';
    public const BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_FIREWALL                   = 'firewall';
    public const BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_AUTHENTICATOR              = 'authenticator';
    public const BUNDLE_CONFIG_PASS_MAX_AGE                                       = 'max_age';
    public const BUNDLE_CONFIG_PASS_WARNING_PERIOD                                = 'warning_period';
    public const BUNDLE_CONFIG_PASS_FORCE_RENEWAL_ON_MAGIC_LINK_LOGIN             = 'force_renewal_on_magic_link_login';
    public const BUNDLE_CONFIG_PASS_RENEWAL_TEXT_TEMPLATE                         = 'renewal_text_template';
    public const BUNDLE_CONFIG_PASS_RENEWAL_HTML_TEMPLATE                         = 'renewal_html_template';
    public const BUNDLE_CONFIG_PASS_EXPIRY_WARNING_TEXT_TEMPLATE                  = 'expiry_warning_text_template';
    public const BUNDLE_CONFIG_PASS_EXPIRY_WARNING_HTML_TEMPLATE                  = 'expiry_warning_html_template';
    public const BUNDLE_CONFIG_PASS_RESET_TEXT_TEMPLATE                           = 'reset_text_template';
    public const BUNDLE_CONFIG_PASS_RESET_HTML_TEMPLATE                           = 'reset_html_template';
    public const BUNDLE_CONFIG_NOTIFICATION_CLASS                                 = 'notification_class';
    public const BUNDLE_CONFIG_EMAIL_CONFIRMATION                                 = 'email_confirmation';
    public const BUNDLE_CONFIG_EMAIL_CONFIRMATION_LIFESPAN                        = 'lifespan';
    public const BUNDLE_CONFIG_EMAIL_CONFIRMATION_TOKEN_CLASS                     = 'token_class';
    public const BUNDLE_CONFIG_EMAIL_CONFIRMATION_TEXT_TEMPLATE                   = 'text_template';
    public const BUNDLE_CONFIG_EMAIL_CONFIRMATION_HTML_TEMPLATE                   = 'html_template';
    public const SECURITY_PROVIDERS                                               = 'providers';
    public const SECURITY_PROVIDERS_ENTITY                                        = 'entity';
    public const SECURITY_PROVIDERS_ENTITY_CLASS                                  = 'class';
    public const SECURITY_PROVIDERS_ENTITY_PROPERTY                               = 'property';

    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder(self::BUNDLE_CONFIG_NAME);
        $rootNode    = $treeBuilder->getRootNode();

        $rootNode
            ->children()
                ->arrayNode(self::BUNDLE_CONFIG_PASS)
                ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_MAX_AGE)
                            ->info('How old a password can get before it expires, as a relative date format ("90 days"). Null: passwords do not expire.')
                            ->defaultNull()
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_WARNING_PERIOD)
                            ->info('How long before its password expires the user is warned, as a relative date format ("14 days"). Null: not before the login is refused.')
                            ->defaultNull()
                        ->end()
                        ->booleanNode(self::BUNDLE_CONFIG_PASS_FORCE_RENEWAL_ON_MAGIC_LINK_LOGIN)
                            ->info('Whether a user whose password is to renew is refused also when it logs in with a magic link. False lets it in: for an app whose users may not use a password at all.')
                            ->defaultTrue()
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RENEWAL_TEXT_TEMPLATE)
                            ->info('The Twig template of the text part of the email PasswordRenewalEmailFactory builds; null for none.')
                            ->defaultValue('@SHQUsers/email/password_renewal.txt.twig')
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RENEWAL_HTML_TEMPLATE)
                            ->info('The Twig template of the HTML part of the email PasswordRenewalEmailFactory builds; null for none.')
                            ->defaultNull()
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_EXPIRY_WARNING_TEXT_TEMPLATE)
                            ->info('The Twig template of the text part of the email PasswordExpiryWarningEmailFactory builds; null for none.')
                            ->defaultValue('@SHQUsers/email/password_expiry_warning.txt.twig')
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_EXPIRY_WARNING_HTML_TEMPLATE)
                            ->info('The Twig template of the HTML part of the email PasswordExpiryWarningEmailFactory builds; null for none.')
                            ->defaultNull()
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RESET_TEXT_TEMPLATE)
                            ->info('The Twig template of the text part of the email PasswordResetEmailFactory builds; null for none.')
                            ->defaultValue('@SHQUsers/email/password_reset.txt.twig')
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RESET_HTML_TEMPLATE)
                            ->info('The Twig template of the HTML part of the email PasswordResetEmailFactory builds; null for none.')
                            ->defaultNull()
                        ->end()
                        ->arrayNode(self::BUNDLE_CONFIG_PASS_RESET)
                            ->addDefaultsIfNotSet()
                            ->children()
                                ->scalarNode(self::BUNDLE_CONFIG_PASS_RESET_TOKEN_CLASS)
                                    ->info('The FQN of the PasswordResetToken class.')
                                    ->defaultValue('\App\Entity\PasswordResetToken')
                                ->end()
                                ->integerNode(self::BUNDLE_CONFIG_PASS_RESET_TOKEN_LIFETIME)
                                    ->info('How long a reset token is valid, in seconds.')
                                    ->min(1)
                                    ->defaultValue(PasswordResetPolicy::DEFAULT_TOKEN_LIFETIME)
                                ->end()
                                ->arrayNode(self::BUNDLE_CONFIG_PASS_RESET_THROTTLING)
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->integerNode(self::BUNDLE_CONFIG_PASS_RESET_THROTTLING_MAX_ACTIVE_TOKENS)
                                            ->info('The max number of non expired requests a user can have at the same time.')
                                            ->defaultValue(PasswordResetPolicy::DEFAULT_MAX_ACTIVE_TOKENS)
                                        ->end()
                                        ->integerNode(self::BUNDLE_CONFIG_PASS_RESET_THROTTLING_MIN_TIME_BETWEEN_TOKENS)
                                            ->info('Minimum time (in seconds) between two password reset requests.')
                                            ->defaultValue(PasswordResetPolicy::DEFAULT_MIN_TIME_BETWEEN_TOKENS)
                                        ->end()
                                    ->end()
                                ->end()
                                ->arrayNode(self::BUNDLE_CONFIG_PASS_RESET_LIFESPAN)
                                    ->addDefaultsIfNotSet()
                                    ->children()
                                        ->integerNode(self::BUNDLE_CONFIG_PASS_RESET_LIFESPAN_AMOUNT_OF)
                                            ->info('How many units an expired token is kept before it can be deleted.')
                                            ->defaultValue(3)
                                        ->end()
                                        ->enumNode(self::BUNDLE_CONFIG_PASS_RESET_LIFESPAN_UNIT)
                                            ->info('The unit in which the amount has to be counted on.')
                                            // See https://www.php.net/manual/en/datetime.formats.relative.php
                                            ->values(['sec', 'second', 'seconds', 'min', 'minute', 'minutes', 'hour', 'hours', 'day', 'days', 'month', 'months', 'year', 'years', 'week', 'weeks'])
                                            ->defaultValue('week')
                                        ->end()
                                    ->end()
                                ->end()
                                ->arrayNode(self::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN)
                                    ->info('Whether a reset signs the user in, through PasswordManager::signInAfterReset(). Off: the user signs in with the new password, which proves it was written as meant and that it works.')
                                    ->canBeEnabled()
                                    ->children()
                                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_FIREWALL)
                                            ->info('The firewall the user signs in to: its authenticator answers, as at any sign-in.')
                                            ->defaultNull()
                                        ->end()
                                        ->scalarNode(self::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_AUTHENTICATOR)
                                            ->info('The authenticator of the firewall that signs the user in, when the firewall has more than one: "json_login", "form_login" or a service id.')
                                            ->defaultNull()
                                        ->end()
                                    ->end()
                                    ->validate()
                                        ->ifTrue(static fn (array $signIn): bool => true === $signIn['enabled'] && null === $signIn[self::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_FIREWALL])
                                        ->thenInvalid('Signing in after a reset needs the firewall to sign in to: set "firewall".')
                                    ->end()
                                ->end()
                            ->end()
                        ->end()
                    ->end()
                ->end()
                ->scalarNode(self::BUNDLE_CONFIG_NOTIFICATION_CLASS)
                    ->info('The class of the app that records the notifications sent to the users, implementing NotificationInterface. Null: none are recorded, and what needs them refuses to run.')
                    ->defaultNull()
                    ->validate()
                        ->ifTrue(static fn (mixed $class): bool => ! is_string($class) || ! is_a($class, NotificationInterface::class, true))
                        ->thenInvalid('The class of the notifications must implement ' . NotificationInterface::class . ': %s given.')
                    ->end()
                ->end()
                ->arrayNode(self::BUNDLE_CONFIG_EMAIL_CONFIRMATION)
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode(self::BUNDLE_CONFIG_EMAIL_CONFIRMATION_LIFESPAN)
                            ->info('How long a confirmation link lasts, as a relative date format (https://www.php.net/manual/en/datetime.formats.php).')
                            ->defaultValue('+1 day')
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_EMAIL_CONFIRMATION_TOKEN_CLASS)
                            ->info('The class of the email confirmation tokens: an app that puts more data in them extends EmailConfirmationToken.')
                            ->defaultValue(EmailConfirmationToken::class)
                            ->validate()
                                ->ifTrue(static fn (mixed $class): bool => ! is_string($class) || ! is_a($class, EmailConfirmationTokenInterface::class, true))
                                ->thenInvalid('The class of the email confirmation tokens must implement ' . EmailConfirmationTokenInterface::class . ': %s given.')
                            ->end()
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_EMAIL_CONFIRMATION_TEXT_TEMPLATE)
                            ->info('The Twig template of the text part of the email EmailConfirmationEmailFactory builds; null for none.')
                            ->defaultValue('@SHQUsers/email/email_confirmation.txt.twig')
                        ->end()
                        ->scalarNode(self::BUNDLE_CONFIG_EMAIL_CONFIRMATION_HTML_TEMPLATE)
                            ->info('The Twig template of the HTML part of the email EmailConfirmationEmailFactory builds; null for none.')
                            ->defaultNull()
                        ->end()
                    ->end()
                ->end()
                ->arrayNode(self::SECURITY_PROVIDERS)
                    ->useAttributeAsKey('name')
                    ->arrayPrototype()
                        ->children()
                            ->scalarNode(self::SECURITY_PROVIDERS_ENTITY_CLASS)->cannotBeEmpty()->end()
                            ->scalarNode(self::SECURITY_PROVIDERS_ENTITY_PROPERTY)->cannotBeEmpty()->end()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
