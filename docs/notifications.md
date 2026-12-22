# Notifications

The bundle records the notifications it asks the app to send to a user: what, through which channel, about what, when it was queued, and when the mailer sent it or failed to. So it knows whether a notification was already sent, and an app can show or audit them. For now it records the warning that a password is about to expire (see [Password renewal](password-renewal.md)); the other emails of the bundle will follow.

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

Without `notification_class` nothing is recorded, and what needs it — the command that warns of the expiry — throws `NotificationClassNotConfigured`.

## Recording a notification

`NotificationManager` creates the notifications and never flushes.

| Method | What it does |
|---|---|
| `record($user, $type, $channel, $reference)` | Creates the notification, queued now, dispatches `NotificationCreatedEvent` and persists it. |
| `wasRecorded($user, $type, $reference)` | Whether a notification of that type about that reference was already recorded for the user. |
| `markSent($id)`, `markFailed($id)` | Records when the mailer sent the notification, or failed to. |

The types and the channels are constants of `NotificationInterface`: `TYPE_PASSWORD_EXPIRY_WARNING`, `CHANNEL_EMAIL`. The reference says what a notification is about, so that the same one is not sent twice: for the warning of an expiry, the date the password expires.

## Sent or failed

An email that carries a notification names it in the header `X-SHQ-Users-Notification` (`NotificationInterface::EMAIL_HEADER`); `PasswordExpiryWarningEmailFactory` adds it. When `symfony/mailer` is installed and `notification_class` is set, `NotificationDeliveryListener` listens to the mailer's `SentMessageEvent` and `FailedMessageEvent` and marks the notification sent or failed: in the request that sent the email, or in the worker of the queue the app routes its emails through.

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
