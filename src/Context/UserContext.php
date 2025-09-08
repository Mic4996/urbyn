<?php

namespace App\Context;

use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use App\Entity\UserSubscription;
use App\Repository\UserNotificationRepository;

class UserContext
{
    public function __construct(
        private readonly Security $security,
        private readonly UserNotificationRepository $notificationRepository
    ) {}

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Obtem a assinatura do usuário autenticado.
     * 
     * @return UserSubscription|null 
     */
    public function getSubscription(): ?UserSubscription
    {
        return $this->getUser()?->getSubscription();
    }

    /**
     * Obtém o número de notificações não lidas para o usuário atual.
     */
    public function getUnreadNotificationCount(): int
    {
        $user = $this->getUser();

        if (!$user) {
            return 0;
        }

        return $this->notificationRepository->countUnreadByUser($user);
    }
}
