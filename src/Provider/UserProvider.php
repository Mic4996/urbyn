<?php

namespace App\Provider;

use App\Bundles\CoreBundle\Entity\Notification;
use App\Bundles\CoreBundle\Repository\NotificationRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Entity\ExternalId;
use App\Entity\Subscription;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use App\Repository\ExternalIdRepository;
use App\Repository\UserRepository;
use App\Security\Exception\UserNotFoundException;
use Psr\Log\LoggerInterface;

class UserProvider
{
    public function __construct(
        private readonly Security $security,
        private readonly ExternalIdRepository $externalIdRepository,
        private readonly UserRepository $userRepository,
        private readonly NotificationRepository $notificationRepository,
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Helper para obter o profile de forma segura e apenas uma vez.
     */
    public function getWorkspaceProfile(): ?WorkspaceProfileInterface
    {
        return $this->workspaceProfileProvider->getProfile();
    }

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Obtem a assinatura do usuário.
     * 
     * @return Subscription|null
     */
    public function getSubscription(): ?Subscription
    {
        $user = $this->getUser();
        return $user?->getSubscription() ?? null;
    }

    /**
     * Busca um identificador externo do usuário por provider.
     *
     * @param string $provider
     * @return string|null
     */
    public function getExternalId(string $provider): ?string
    {
        $user = $this->getUser();
        if ($user === null) {
            $this->logger->warning('Tentativa de obter ExternalId sem estar autenticado.');
            return null;
        }

        return $this->getUserExternalId($user, $provider);
    }

    public function getUserExternalId(User $user, string $provider): ?string
    {
        /** @var ExternalId|null $externalId */
        $externalId = $user->getExternalIds()
            ->filter(fn (ExternalId $id) => $id->getProvider() === $provider)
            ->first();

        if (!$externalId) {
            $this->logger->warning(sprintf(
                'Nenhum ExternalId encontrado para usuário %d e provider "%s".',
                $user->getId(),
                $provider
            ));
            return null;
        }

        return $externalId->getIdentifier();
    }

    /**
     * Resolve o usuário a partir dos dados fornecidos.
     *
     * Ordem de busca:
     * 1. Pelo user_id (metadata)
     * 2. Pelo email
     * 3. Pelo customer_id
     *
     * @throws UserNotFoundException
     */
    public function resolve(?string $userId, ?string $email, ?string $customerId): User
    {
        if ($userId !== null) {
            $user = $this->userRepository->find($userId);
            if ($user !== null) {
                return $user;
            }
        }

        if ($email !== null) {
            $user = $this->userRepository->findOneBy(['email' => $email]);
            if ($user !== null) {
                return $user;
            }
        }

        if ($customerId !== null) {
            $externalId = $this->externalIdRepository->findOneBy([
                'provider' => ExternalId::PROVIDER_STRIPE_CUSTOMER_ID,
                'identifier' => $customerId
            ]);
            if ($externalId !== null && $externalId->getUser() !== null) {
                return $externalId->getUser();
            }
        }

        throw new UserNotFoundException("Usuário não encontrado para dados Stripe fornecidos.");
    }

    /**
     * Obtém o número total de notificações não lidas para o usuário atual,
     * incluindo notificações diretas e notificações do workspace ativo.
     */
    public function getUnreadNotificationCount(): int
    {
        $user = $this->getUser();
        if (!$user) return 0;

        // Contagem de notificações do Usuário
        $count = $this->notificationRepository->countUnread($user->getId(), Notification::OWNER_USER);

        // Notificações do Workspace (Carregamento sob demanda)
        $profile = $this->getWorkspaceProfile();
        // Contagem de notificações do Workspace (se ele tiver um perfil ativo)
        if ($profile !== null) {
            $count += $this->notificationRepository->countUnread(
                $profile->getId(), 
                Notification::OWNER_WORKSPACE
            );
        }

        return $count;
    }

    /**
     * Retorna as últimas notificações para preencher o dropdown.
     * @return Notification[]
     */
    public function getRecentNotifications(int $limit = 9): array
    {
        $user = $this->getUser();
        if (!$user) return [];

        $owners = [
            ['type' => Notification::OWNER_USER, 'id' => $user->getId()]
        ];

        $profile = $this->getWorkspaceProfile();
        if ($profile !== null) {
            $owners[] = ['type' => Notification::OWNER_WORKSPACE, 'id' => $profile->getId()];
        }

        return $this->notificationRepository->findRecentForOwners($owners, false, $limit);
    }
}
