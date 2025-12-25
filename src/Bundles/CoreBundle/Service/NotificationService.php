<?php

declare(strict_types=1);

namespace App\Bundles\CoreBundle\Service;

use App\Bundles\CoreBundle\Entity\Notification;
use Doctrine\ORM\EntityManagerInterface;

class NotificationService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager
    ) {}

    /**
     * Notifica um Workspace (visto por todos os admins do workspace)
     */
    public function notifyWorkspace(int $workspaceId, string $title, string $message, string $type = Notification::TYPE_INFO, ?string $link = null): void
    {
        $this->createNotification(Notification::OWNER_WORKSPACE, $workspaceId, $title, $message, $type, $link);
    }

    /**
     * Notifica um Usuário específico (pessoal)
     */
    public function notifyUser(int $userId, string $title, string $message, string $type = Notification::TYPE_INFO, ?string $link = null): void
    {
        $this->createNotification(Notification::OWNER_USER, $userId, $title, $message, $type, $link);
    }

    private function createNotification(string $ownerType, int $ownerId, string $title, string $message, string $type, ?string $link): void
    {
        $notification = new Notification();
        $notification->setTitle($title);
        $notification->setMessage($message);
        $notification->setType($type);
        $notification->setOwnerType($ownerType);
        $notification->setOwnerId($ownerId);
        $notification->setLink($link);

        $this->entityManager->persist($notification);
        $this->entityManager->flush();
    }
}