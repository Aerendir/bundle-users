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

use Doctrine\ORM\Events;
use SerendipityHQ\Bundle\UsersBundle\Doctrine\UserEncodePasswordListener;
use SerendipityHQ\Bundle\UsersBundle\Email\EmailConfirmationEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Email\PasswordExpiryWarningEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Email\PasswordRenewalEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\Email\PasswordResetEmailFactory;
use SerendipityHQ\Bundle\UsersBundle\EventListener\NotificationDeliveryListener;
use SerendipityHQ\Bundle\UsersBundle\Form\PasswordResetFormHandler;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordHelper;
use SerendipityHQ\Bundle\UsersBundle\Helper\PasswordResetHelper;
use SerendipityHQ\Bundle\UsersBundle\Manager\EmailConfirmationManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\NotificationManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\PasswordRenewalManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManager;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerInterface;
use SerendipityHQ\Bundle\UsersBundle\Manager\UsersManagerRegistry;
use SerendipityHQ\Bundle\UsersBundle\Model\EmailConfirmationTokenInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\Property\HasPlainPasswordInterface;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordExpiryPolicy;
use SerendipityHQ\Bundle\UsersBundle\Security\Policy\PasswordResetPolicy;
use SerendipityHQ\Bundle\UsersBundle\Security\UserPasswordRenewalStatusChecker;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\EmailConfirmation\TokenValidator;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenEncoder as PasswordResetTokenEncoder;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenGenerator as PasswordResetTokenGenerator;
use SerendipityHQ\Bundle\UsersBundle\Util\PasswordReset\TokenValidator as PasswordResetTokenValidator;
use SerendipityHQ\Bundle\UsersBundle\Workflow\Activation;
use SerendipityHQ\Bundle\UsersBundle\Workflow\EmailConfirmation;
use SerendipityHQ\Bundle\UsersBundle\Workflow\PasswordRenewal;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\DependencyInjection\Reference;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;
use Symfony\Component\Mailer\Event\FailedMessageEvent;
use Symfony\Component\Mailer\Event\SentMessageEvent;
use Symfony\Component\Mime\Email;

final class SHQUsersExtension extends Extension implements PrependExtensionInterface
{
    public function prepend(ContainerBuilder $containerBuilder): void
    {
        $securityExtConfig       = $containerBuilder->getExtensionConfig('security');
        $securityEntityProviders = $securityExtConfig[0][Configuration::SECURITY_PROVIDERS] ?? null;

        if (false === is_array($securityEntityProviders)) {
            throw new \InvalidArgumentException('Security providers are not listed.');
        }

        $providers = [];
        foreach ($securityEntityProviders as $provider => $config) {
            if (false === isset($config[Configuration::SECURITY_PROVIDERS_ENTITY])) {
                throw new \RuntimeException('It seems you have not configured any Entity User Provider in the security of Symfony. Configure one to use SHQUsersBundle.');
            }

            $providers[$provider] = [
                Configuration::SECURITY_PROVIDERS_ENTITY_CLASS    => $config[Configuration::SECURITY_PROVIDERS_ENTITY][Configuration::SECURITY_PROVIDERS_ENTITY_CLASS],
                Configuration::SECURITY_PROVIDERS_ENTITY_PROPERTY => $config[Configuration::SECURITY_PROVIDERS_ENTITY][Configuration::SECURITY_PROVIDERS_ENTITY_PROPERTY],
            ];
        }

        $containerBuilder->prependExtensionConfig(Configuration::BUNDLE_CONFIG_NAME, [Configuration::SECURITY_PROVIDERS => $providers]);

        $containerBuilder->prependExtensionConfig('framework', ['workflows' => [Activation::NAME => Activation::definition(), EmailConfirmation::NAME => EmailConfirmation::definition(), PasswordRenewal::NAME => PasswordRenewal::definition()]]);
    }

    public function load(array $configs, ContainerBuilder $containerBuilder): void
    {
        $configuration = new Configuration();
        $config        = $this->processConfiguration($configuration, $configs);

        $loader = new YamlFileLoader($containerBuilder, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        /** @var string $passResetTokenClass */
        $passResetTokenClass = $config[Configuration::BUNDLE_CONFIG_PASS][Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_TOKEN_CLASS];

        /** @var int $passResetLifespanAmountOf */
        $passResetLifespanAmountOf = $config[Configuration::BUNDLE_CONFIG_PASS][Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_LIFESPAN][Configuration::BUNDLE_CONFIG_PASS_RESET_LIFESPAN_AMOUNT_OF];

        /** @var string $passResetLifespanUnit */
        $passResetLifespanUnit = $config[Configuration::BUNDLE_CONFIG_PASS][Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_LIFESPAN][Configuration::BUNDLE_CONFIG_PASS_RESET_LIFESPAN_UNIT];

        /** @var int $passResetThrottlingMaxActiveTokens */
        $passResetThrottlingMaxActiveTokens = $config[Configuration::BUNDLE_CONFIG_PASS][Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_THROTTLING][Configuration::BUNDLE_CONFIG_PASS_RESET_THROTTLING_MAX_ACTIVE_TOKENS];

        /** @var int $passResetThrottlingMinTimeBetweenTokens */
        $passResetThrottlingMinTimeBetweenTokens = $config[Configuration::BUNDLE_CONFIG_PASS][Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_THROTTLING][Configuration::BUNDLE_CONFIG_PASS_RESET_THROTTLING_MIN_TIME_BETWEEN_TOKENS];

        /** @var string $appSecret */
        $appSecret                          = $containerBuilder->getParameter('kernel.secret');
        $dispatcherReference                = new Reference('event_dispatcher');
        $entityManagerReference             = new Reference('doctrine.orm.default_entity_manager');
        $formFactoryReference               = new Reference('form.factory');
        $propertyAccessorReference          = new Reference('property_accessor');
        $routerReference                    = new Reference('router.default');
        $userPasswordHasherFactoryReference = new Reference('security.password_hasher_factory');
        $sessionReference                   = new Reference('request_stack');

        /** @var array{lifespan: string, token_class: class-string<EmailConfirmationTokenInterface>, text_template: string|null, html_template: string|null} $emailConfirmationConfig */
        $emailConfirmationConfig       = $config[Configuration::BUNDLE_CONFIG_EMAIL_CONFIRMATION];
        $emailConfirmationLifespan     = $emailConfirmationConfig[Configuration::BUNDLE_CONFIG_EMAIL_CONFIRMATION_LIFESPAN];
        $emailConfirmationTokenClass   = $emailConfirmationConfig[Configuration::BUNDLE_CONFIG_EMAIL_CONFIRMATION_TOKEN_CLASS];
        $emailConfirmationTextTemplate = $emailConfirmationConfig[Configuration::BUNDLE_CONFIG_EMAIL_CONFIRMATION_TEXT_TEMPLATE];
        $emailConfirmationHtmlTemplate = $emailConfirmationConfig[Configuration::BUNDLE_CONFIG_EMAIL_CONFIRMATION_HTML_TEMPLATE];

        /** @var array{max_age: string|null, warning_period: string|null, force_renewal_on_magic_link_login: bool, renewal_text_template: string|null, renewal_html_template: string|null, expiry_warning_text_template: string|null, expiry_warning_html_template: string|null, reset_text_template: string|null, reset_html_template: string|null, reset_request: array{token_lifetime: int, then_sign_in: array{enabled: bool, firewall: string|null, authenticator: string|null}}} $passwordConfig */
        $passwordConfig               = $config[Configuration::BUNDLE_CONFIG_PASS];
        $passwordMaxAge               = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_MAX_AGE];
        $passwordWarningPeriod        = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_WARNING_PERIOD];
        $forceRenewalOnMagicLinkLogin = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_FORCE_RENEWAL_ON_MAGIC_LINK_LOGIN];
        $passwordRenewalTextTemplate  = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RENEWAL_TEXT_TEMPLATE];
        $passwordRenewalHtmlTemplate  = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RENEWAL_HTML_TEMPLATE];
        $passwordResetTextTemplate    = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RESET_TEXT_TEMPLATE];
        $expiryWarningTextTemplate    = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_EXPIRY_WARNING_TEXT_TEMPLATE];
        $expiryWarningHtmlTemplate    = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_EXPIRY_WARNING_HTML_TEMPLATE];
        $passwordResetHtmlTemplate    = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RESET_HTML_TEMPLATE];
        $passResetTokenLifetime       = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_TOKEN_LIFETIME];
        $passResetSignIn              = $passwordConfig[Configuration::BUNDLE_CONFIG_PASS_RESET][Configuration::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN];
        $passResetSignInFirewall      = $passResetSignIn['enabled'] ? $passResetSignIn[Configuration::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_FIREWALL] : null;
        $passResetSignInAuthenticator = $passResetSignIn[Configuration::BUNDLE_CONFIG_PASS_RESET_THEN_SIGN_IN_AUTHENTICATOR];

        /** @var class-string<NotificationInterface>|null $notificationClass */
        $notificationClass             = $config[Configuration::BUNDLE_CONFIG_NOTIFICATION_CLASS];
        $notificationManagerDefinition = new Definition(NotificationManager::class, [$entityManagerReference, $dispatcherReference, $notificationClass]);
        $containerBuilder->setDefinition(NotificationManager::class, $notificationManagerDefinition)->setPublic(true);

        // Marks the notifications sent or failed: only when there are notifications, and a mailer to tell.
        if (null !== $notificationClass && class_exists(SentMessageEvent::class)) {
            $notificationDeliveryListenerDefinition = (new Definition(NotificationDeliveryListener::class, [new Reference(NotificationManager::class), $entityManagerReference]))
                ->addTag('kernel.event_listener', ['event' => SentMessageEvent::class, 'method' => 'onSent'])
                ->addTag('kernel.event_listener', ['event' => FailedMessageEvent::class, 'method' => 'onFailed']);
            $containerBuilder->setDefinition(NotificationDeliveryListener::class, $notificationDeliveryListenerDefinition);
        }

        $passwordExpiryPolicyDefinition = new Definition(PasswordExpiryPolicy::class, [$passwordMaxAge, $passwordWarningPeriod]);
        $containerBuilder->setDefinition(PasswordExpiryPolicy::class, $passwordExpiryPolicyDefinition)->setPublic(true);

        $containerBuilder->setDefinition(PasswordResetPolicy::class, new Definition(PasswordResetPolicy::class, [$passResetTokenLifetime, $passResetThrottlingMaxActiveTokens, $passResetThrottlingMinTimeBetweenTokens, sprintf('%d %s', $passResetLifespanAmountOf, $passResetLifespanUnit)]))->setPublic(true);

        $passwordRenewalStatusCheckerDefinition = $containerBuilder->getDefinition(UserPasswordRenewalStatusChecker::class);
        $passwordRenewalStatusCheckerDefinition->setArgument('$forceRenewalOnMagicLinkLogin', $forceRenewalOnMagicLinkLogin);
        $passwordRenewalStatusCheckerDefinition->setArgument('$expiryPolicy', new Reference(PasswordExpiryPolicy::class));

        // Optional: only when the app can build templated emails.
        if (class_exists(Email::class) && class_exists(TemplatedEmail::class)) {
            $translatorReference = new Reference('translator', ContainerInterface::NULL_ON_INVALID_REFERENCE);

            $emailConfirmationEmailFactoryDefinition = new Definition(EmailConfirmationEmailFactory::class, [$translatorReference, $emailConfirmationTextTemplate, $emailConfirmationHtmlTemplate]);
            $containerBuilder->setDefinition(EmailConfirmationEmailFactory::class, $emailConfirmationEmailFactoryDefinition)->setPublic(true);

            $passwordRenewalEmailFactoryDefinition = new Definition(PasswordRenewalEmailFactory::class, [$translatorReference, $passwordRenewalTextTemplate, $passwordRenewalHtmlTemplate]);
            $containerBuilder->setDefinition(PasswordRenewalEmailFactory::class, $passwordRenewalEmailFactoryDefinition)->setPublic(true);

            $expiryWarningEmailFactoryDefinition = new Definition(PasswordExpiryWarningEmailFactory::class, [$translatorReference, $expiryWarningTextTemplate, $expiryWarningHtmlTemplate]);
            $containerBuilder->setDefinition(PasswordExpiryWarningEmailFactory::class, $expiryWarningEmailFactoryDefinition)->setPublic(true);

            $passwordResetEmailFactoryDefinition = new Definition(PasswordResetEmailFactory::class, [$translatorReference, $passwordResetTextTemplate, $passwordResetHtmlTemplate]);
            $containerBuilder->setDefinition(PasswordResetEmailFactory::class, $passwordResetEmailFactoryDefinition)->setPublic(true);
        }

        $emailConfirmationTokenEncoderDefinition = new Definition(TokenEncoder::class, [$emailConfirmationTokenClass]);
        $containerBuilder->setDefinition(TokenEncoder::class, $emailConfirmationTokenEncoderDefinition)->setPublic(true);

        $passwordResetTokenEncoderDefinition = new Definition(PasswordResetTokenEncoder::class);
        $containerBuilder->setDefinition(PasswordResetTokenEncoder::class, $passwordResetTokenEncoderDefinition)->setPublic(true);

        $managerRegistryDefinition = new Definition(UsersManagerRegistry::class);
        $containerBuilder->setDefinition(UsersManagerRegistry::class, $managerRegistryDefinition);

        /** @var array<string, array{class: string, property: string}> $providers */
        $providers = $config[Configuration::SECURITY_PROVIDERS];

        foreach ($providers as $provider => $providerConfig) {
            $secUserClass = $providerConfig[Configuration::SECURITY_PROVIDERS_ENTITY_CLASS];

            $secUserProperty = $providerConfig[Configuration::SECURITY_PROVIDERS_ENTITY_PROPERTY];

            $manager           = 'shq_users.managers.' . $provider;
            $managerDefinition = new Definition(UsersManager::class, [$provider, $secUserClass, $secUserProperty, $dispatcherReference, $entityManagerReference, $propertyAccessorReference]);
            $containerBuilder->setDefinition($manager, $managerDefinition);
            $managerRegistryDefinition->addMethodCall('addManager', [$provider, new Reference($manager)]);

            // Autowires the manager of a provider by the name of the argument: UsersManagerInterface $adminsManager.
            $containerBuilder->registerAliasForArgument($manager, UsersManagerInterface::class, $provider . 'Manager');

            // One generator and one validator per provider, as the property holding the unique belongs to the provider: an app decorates them by these ids.
            $emailConfirmationTokenGenerator           = 'shq_users.email_confirmation.token_generator.' . $provider;
            $emailConfirmationTokenGeneratorDefinition = new Definition(TokenGenerator::class, [$appSecret, $propertyAccessorReference, $secUserProperty, $emailConfirmationTokenClass]);
            $containerBuilder->setDefinition($emailConfirmationTokenGenerator, $emailConfirmationTokenGeneratorDefinition);

            $emailConfirmationTokenValidator           = 'shq_users.email_confirmation.token_validator.' . $provider;
            $emailConfirmationTokenValidatorDefinition = new Definition(TokenValidator::class, [$appSecret, $propertyAccessorReference, $secUserProperty]);
            $containerBuilder->setDefinition($emailConfirmationTokenValidator, $emailConfirmationTokenValidatorDefinition);

            $emailConfirmationManagerDefinition = new Definition(EmailConfirmationManager::class, [
                new Reference('state_machine.' . EmailConfirmation::NAME),
                new Reference($emailConfirmationTokenGenerator),
                new Reference(TokenEncoder::class),
                new Reference($emailConfirmationTokenValidator),
                $entityManagerReference,
                $dispatcherReference,
                $secUserClass,
                $secUserProperty,
                $emailConfirmationLifespan,
                new Reference(NotificationManager::class),
            ]);
            $containerBuilder->setDefinition(EmailConfirmationManager::class, $emailConfirmationManagerDefinition)->setPublic(true);

            $passwordRenewalManagerDefinition = new Definition(PasswordRenewalManager::class, [
                new Reference('state_machine.' . PasswordRenewal::NAME),
                $userPasswordHasherFactoryReference,
                $entityManagerReference,
                $dispatcherReference,
                new Reference(PasswordExpiryPolicy::class),
                $secUserClass,
                new Reference(NotificationManager::class),
            ]);
            $containerBuilder->setDefinition(PasswordRenewalManager::class, $passwordRenewalManagerDefinition)->setPublic(true);

            $passwordHelperDefinition  = new Definition(PasswordHelper::class, [$secUserProperty, $userPasswordHasherFactoryReference, $formFactoryReference, $routerReference]);
            $containerBuilder->setDefinition(PasswordHelper::class, $passwordHelperDefinition);

            // As for the email confirmation, one generator and one validator per provider: an app decorates them by these ids.
            $passwordResetTokenGenerator           = 'shq_users.password_reset.token_generator.' . $provider;
            $passwordResetTokenGeneratorDefinition = new Definition(PasswordResetTokenGenerator::class, [$appSecret, $propertyAccessorReference, $secUserProperty]);
            $containerBuilder->setDefinition($passwordResetTokenGenerator, $passwordResetTokenGeneratorDefinition);

            $passwordResetTokenValidator           = 'shq_users.password_reset.token_validator.' . $provider;
            $passwordResetTokenValidatorDefinition = new Definition(PasswordResetTokenValidator::class, [$appSecret, $propertyAccessorReference, $secUserProperty]);
            $containerBuilder->setDefinition($passwordResetTokenValidator, $passwordResetTokenValidatorDefinition);

            // Like the manager, the helper is a service of each provider, autowired by the name of the argument: PasswordResetHelper $adminsPasswordResetHelper.
            $passwordResetHelper           = 'shq_users.password_reset.helper.' . $provider;
            $passwordResetHelperDefinition = new Definition(PasswordResetHelper::class, [new Reference($passwordResetTokenGenerator), $sessionReference, new Reference(PasswordResetPolicy::class)]);
            $containerBuilder->setDefinition($passwordResetHelper, $passwordResetHelperDefinition);
            $containerBuilder->registerAliasForArgument($passwordResetHelper, PasswordResetHelper::class, $provider . 'PasswordResetHelper');

            $passwordManagerDefinition = new Definition(PasswordManager::class, [$secUserClass, $secUserProperty, $entityManagerReference, $dispatcherReference, $passwordHelperDefinition, new Reference($passwordResetHelper), new Reference(PasswordResetPolicy::class), new Reference(PasswordResetTokenEncoder::class), new Reference($passwordResetTokenValidator), $passResetTokenClass, $passwordRenewalManagerDefinition, new Reference('security.helper', ContainerInterface::NULL_ON_INVALID_REFERENCE), $passResetSignInFirewall, $passResetSignInAuthenticator, new Reference(NotificationManager::class)]);
            $containerBuilder->setDefinition(PasswordManager::class, $passwordManagerDefinition);

            $passwordResetFormHandlerDefinition = new Definition(PasswordResetFormHandler::class, [$passwordManagerDefinition, new Reference($passwordResetHelper), $secUserProperty]);
            $containerBuilder->setDefinition(PasswordResetFormHandler::class, $passwordResetFormHandlerDefinition)->setPublic(true);

            if (\is_subclass_of($secUserClass, HasPlainPasswordInterface::class)) {
                $userEncodePasswordListenerDefinition = (new Definition(UserEncodePasswordListener::class, [$passwordManagerDefinition, $passwordRenewalManagerDefinition]))
                    ->addTag(
                        'doctrine.orm.entity_listener',
                        [
                            'event'                                  => Events::preFlush,
                            Configuration::SECURITY_PROVIDERS_ENTITY => $secUserClass,
                            'lazy'                                   => true,
                        ],
                    );
                $containerBuilder->setDefinition(UserEncodePasswordListener::class, $userEncodePasswordListenerDefinition);
            }
        }

        // With a single provider, UsersManagerInterface is its manager and PasswordResetHelper its helper.
        if (1 === \count($providers)) {
            $provider = array_key_first($providers);
            $containerBuilder->setAlias(UsersManagerInterface::class, 'shq_users.managers.' . $provider)->setPublic(true);
            $containerBuilder->setAlias(PasswordResetHelper::class, 'shq_users.password_reset.helper.' . $provider)->setPublic(true);
        }
    }
}
