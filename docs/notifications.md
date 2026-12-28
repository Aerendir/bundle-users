# Notifications

The bundle records the notifications it asks the app to send to a user: what, through which channel, about what, when it was queued, and when the mailer sent it or failed to. So it knows whether a notification was already sent, and an app can show or audit them. It records every email of the bundle: the warning that a password is about to expire and the request to renew it (see [Password renewal](password-renewal.md)), the link of a [password reset](password-reset.md) and the one that [confirms an email](email-confirmation.md).

## The class of the notifications

The app writes the class, as it writes the user: the bundle cannot know the type of its identifier, the entity of its users, nor what else the app wants to keep. It implements `NotificationInterface`, has a constructor without arguments, and uses `NotificationTrait` for the type, the channel, the reference and the three dates.

```php
use Doctrine\ORM\Mapping as ORM;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationInterface;
use SerendipityHQ\Bundle\UsersBundle\Model\NotificationTrait;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity]
class Notification implements NotificationInterface
{
    use NotificationTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): UserInterface
    {
        return $this->user;
    }

    public function setUser(UserInterface $user): void
    {
        \assert($user instanceof User);
        $this->user = $user;
    }
}
```

```yaml
# config/packages/shq_users.yaml
shq_users:
    notification_class: App\Entity\Notification
```

The log is optional. Without `notification_class` nothing is recorded and the emails are sent all the same; only the command that warns of the expiry needs it, to warn once, and throws `NotificationClassNotConfigured`.

## Recording a notification

`NotificationManager` creates the notifications and never flushes.

| Method | What it does |
|---|---|
| `record($user, $type, $channel, $reference)` | Creates the notification, queued now, dispatches `NotificationCreatedEvent` and persists it. |
| `recordWhenConfigured($user, $type, $channel, $reference)` | The same, but returns null, and records nothing, without `notification_class`. |
| `wasRecorded($user, $type, $reference)` | Whether a notification of that type about that reference was already recorded for the user. |
| `markSent($id)`, `markFailed($id)` | Records when the mailer sent the notification, or failed to. |

The type is a case of `NotificationTypeEnum`, below, and the channel one of `NotificationChannelEnum`, for now `Email` alone: the log holds the notifications of the bundle, and an app cannot add types of its own. The database keeps their values, as `password_reset`. The reference says what a notification is about.

| Type | Recorded by | Reference |
|---|---|---|
| `PasswordExpiryWarning` | `shq:user:password:warn` | the date the password expires, so that the same expiry is not warned twice |
| `PasswordRenewal` | `shq:user:password:expire` and `shq:user:password:force-renew`, with `--notify` | the date the password expires |
| `EmailConfirmation` | `EmailConfirmationManager::requestConfirmation()` | the email to confirm |
| `PasswordReset` | `PasswordManager::requestReset()` | none |

## Sent or failed

An email that carries a notification names it in the header `X-SHQ-Users-Notification` (`NotificationInterface::EMAIL_HEADER`); the factories of the bundle add it when they receive the notification of the event. The notification must be saved before the email leaves: until then it may have no identifier, and who sends the email may not find it. When `symfony/mailer` is installed and `notification_class` is set, `NotificationDeliveryListener` listens to the mailer's `SentMessageEvent` and `FailedMessageEvent` and marks the notification sent or failed: in the request that sent the email, or in the worker of the queue the app routes its emails through.

## Reading the log

The notifications are entities of the app: it reads them as any other, for example the ones sent to a user, the latest first.

```php
$notifications = $entityManager->getRepository(Notification::class)->findBy(['user' => $user], ['queuedAt' => 'DESC']);
```

One with neither `sentAt` nor `failedAt` was recorded and its outcome is not known yet: its email is still in the queue, or never reached the mailer.

## Your own data

`NotificationCreatedEvent` comes before the notification is saved: the app fills there the data of its own.

```php
#[AsEventListener]
final class NameTheCampaign
{
    public function __invoke(NotificationCreatedEvent $event): void
    {
        $event->getNotification()->setCampaign('winter');
    }
}
```
