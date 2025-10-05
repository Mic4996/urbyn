<?php

namespace App\Bundles\Workspace\Resolver;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileResolverInterface;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\CommercialBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\CommercialBundle\Exception\CommercialAccountNotFoundException;
use App\Entity\User;
use App\Enum\ProductType;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

/**
 * Resolve o CommercialAccount para um usuário. Lança exceção se não encontrado.
 */
#[AutoconfigureTag('app.workspace_profile_resolver')]
class CommercialAccountResolver implements WorkspaceProfileResolverInterface
{
    public function __construct(
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function supportsType(ProductType $type): bool
    {
        return $type === ProductType::COMMERCIAL;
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

    public function getManagerRouteName(): string
    {
        return 'commercial_manager.profile.index';
    }

    public function getManagerRouteParams(WorkspaceProfileInterface $profile): array
    {
        return ['workspace_profile_id' => $profile->getId()];
    }

    public function getCreationRouteName(): string
    {
        return 'commercial_creation.profile_create_wizard_start';
    }
}
