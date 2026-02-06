<?php

namespace App\Bundles\Core\Provider\Workspace;

use App\Bundles\Core\Contracts\Platform\Notification\NotificationProviderInterface;
use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Repository\NotificationRepository;
use App\Provider\WorkspaceProfileProvider;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.notification_provider')]
class WorkspaceNotificationProvider implements NotificationProviderInterface
{
    public function __construct(private WorkspaceProfileProvider $profileProvider, private NotificationRepository $repo) {}

    public function supports(): bool { return $this->profileProvider->getProfile() !== null; }

    public function getUnreadCount(): int {
        $profile = $this->profileProvider->getProfile();
        return $this->repo->countUnread($profile->getId(), Notification::OWNER_WORKSPACE);
    }
    
    public function getRecent(int $limit): array {
        $profile = $this->profileProvider->getProfile();
        return $this->repo->findRecentForOwners([
            ['type' => Notification::OWNER_WORKSPACE, 'id' => $profile->getId()]
        ], false, $limit);
    }
}