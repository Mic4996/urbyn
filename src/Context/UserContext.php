<?php

namespace App\Context;

use App\Entity\Subscription;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use App\Repository\UserNotificationRepository;
use App\Service\GuestIdentifier;

/**
 * @deprecated Use UserProvider instead.
 */
class UserContext
{
    public function __construct(
        private readonly Security $security,
        private readonly GuestIdentifier $guestIdentifier,
        private readonly UserNotificationRepository $notificationRepository
    ) {}

    /**
     * Obtém o identificador do visitante (guest) da sessão atual.
     */
    public function getGuestId(): ?string
    {
        return $this->guestIdentifier->getOrCreateId();
    }

    /**
     * Limpa o identificador do visitante (guest) da sessão atual.
     */
    public function clearGuestId(): void
    {
        $this->guestIdentifier->clear();
    }

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Obtem a assinatura do usuário autenticado.
     * 
     * @return Subscription|null 
     */
    public function getSubscription(): ?Subscription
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
