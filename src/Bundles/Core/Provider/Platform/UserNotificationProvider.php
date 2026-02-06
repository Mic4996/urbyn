<?php

namespace App\Bundles\Core\Provider\Notification;

use App\Bundles\Core\Contracts\Platform\Notification\NotificationProviderInterface;
use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Repository\NotificationRepository;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.notification_provider')]
class UserNotificationProvider implements NotificationProviderInterface
{
    public function __construct(private Security $security, private NotificationRepository $repo) {}

    public function supports(): bool { return $this->security->getUser() !== null; }

    public function getUnreadCount(): int {
        return $this->repo->countUnread($this->security->getUser()->getId(), Notification::OWNER_USER);
    }

    public function getRecent(int $limit): array {
        return $this->repo->findRecentForOwners([
            ['type' => Notification::OWNER_USER, 'id' => $this->security->getUser()->getId()]
        ], false, $limit);
    }
}