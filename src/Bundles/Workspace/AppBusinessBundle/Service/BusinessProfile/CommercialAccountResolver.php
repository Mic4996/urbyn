<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileResolverInterface;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException;
use App\Entity\User;
use App\Enum\ProductProfileType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Resolve o CommercialAccount para um usuário. Lança exceção se não encontrado.
 */
class CommercialAccountResolver implements WorkspaceProfileResolverInterface
{
    public function __construct(
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function supportsType(ProductProfileType $type): bool
    {
        return $type === ProductProfileType::BUSINESS;
    }

    public function resolve(User $user): ?WorkspaceProfileInterface
    {
        /** @var CommercialAccount|null $commercialAccount */
        $commercialAccount = $this->commercialAccountRepository->findOneBy(['user' => $user]);

        if ($commercialAccount === null) {
            $this->logger->info(sprintf('Nenhum CommercialAccount encontrado para o usuário %d. Lançando exceção para redirecionar para a criação.', $user->getId()));
            throw new CommercialAccountNotFoundException(sprintf('Perfil comercial não encontrado para o usuário %d.', $user->getId()));
        }/*  else {
            $this->logger->info(sprintf('CommercialAccount existente encontrado para o usuário %d.', $user->getId()));
        } */

        return $commercialAccount;
    }

    /**
     * Retorna o nome da rota do dashboard para o perfil comercial.
     */
    public function getDashboardRoute(): string
    {
        return 'business_manager.profile.index';
    }
}
