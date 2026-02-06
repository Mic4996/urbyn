<?php

namespace App\Bundles\Core\Contracts\Platform\Notification;

use App\Bundles\Core\Entity\Notification;

interface NotificationProviderInterface
{
    public function getUnreadCount(): int;
    
    /** @return Notification[] */
    public function getRecent(int $limit): array;

    /** Define se o provedor deve rodar (ex: checar se o perfil está ativo) */
    public function supports(): bool;
}