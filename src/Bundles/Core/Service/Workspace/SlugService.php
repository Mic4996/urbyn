<?php

namespace App\Bundles\Core\Service\Workspace;

use App\Bundles\Core\Entity\Workspace\SlugChangeHistory;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Repository\Workspace\SlugChangeHistoryRepository;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Helper\RequestHelper;
use App\Service\SmartSlugGenerator;
use Symfony\Component\HttpFoundation\Request;

class SlugService
{
    public function __construct(
        private readonly SlugChangeHistoryRepository $historyRepository,
        private readonly WorkspaceProfileRepository $profileRepository,
        private readonly SmartSlugGenerator $slugGenerator
    ) {}

    public function getLastChange(WorkspaceProfile $profile): ?SlugChangeHistory {
        return $this->historyRepository->getLast($profile);
    }

    public function getPaginatedChanges(
        WorkspaceProfile $profile,
        Request $request
    ): array {

        // Obter dados de paginação
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        $result = $this->historyRepository->getPaginatedChanges($profile, $currentPage, $limitRows);

        // Atualizar dados de paginação
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $pagination['limitRows']);

        // merge result com pagination
        return array_merge($result, ['pagination' => $pagination]);
    }

    public function isValid(?string $slug): bool {
        
        if ($slug === null) {
            return false;
        }

        return $this->slugGenerator->validate(
            $slug, 
            function(string $s) {
                // Não pode existir um perfil ativo com esse slug
                $existsInProfiles = $this->profileRepository->findOneBy(['slug' => $s]);
                
                // Não pode estar no histórico como "não disponível"
                $existsInHistory = $this->historyRepository->findOneBy(['slug' => $s]);
                $isReserved = $existsInHistory && !$existsInHistory->isAllowedToChangeSlug();

                return !$existsInProfiles && !$isReserved;
            },
            SmartSlugGenerator::MAX_LENGTH_COMMERCIAL_HANDLE
        );
    }


/*     public function update(FormInterface $form, CommercialAccount $commercialAccount): void 
    {
        try {

            $handle = $form->get('handle')->getData();
            if ($handle === null) {
                throw new UserFacingException("O nome do perfil não pode ser nulo.");
            }

            $isValidSlug = $this->slugGenerator->validate(
                $handle, fn(string $slug) => $this->commercialAccountRepository->findOneBy(['handle' => $slug]) === null
            );
            if(!$isValidSlug) {
                throw new UserFacingException("Não foi possível alterar o handle pois não era valído.");
            }

            // Obter ultimo histórico de handle
            $lastHandle = $this->getLastHandleByProfile($commercialAccount);
            if ($lastHandle !== null && $lastHandle->getChangedAt()->diff(new \DateTime())->days < 30) {
                throw new UserFacingException("Não é possível alterar o handle do perfil antes de 30 dias.");
            }

            // Verificar se o handle já está em uso
            $profileWithHandle = $this->commercialAccountRepository->findOneBy(['handle' => $handle]);
            if ($profileWithHandle !== null) {
                throw new UserFacingException("O nome '$handle' já está em uso.");
            }

            $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($commercialAccount, $handle) {
                $commercialAccount->setHandle($handle);
                $em->persist($commercialAccount);

                // Salvar o novo handle no histórico
                $history = new CommercialHandleHistory($commercialAccount, $handle);
                $em->persist($history);
            });

        } catch (\Throwable $e) {
            $this->logger->error("Algo deu errado, Não foi possivel salvar os dados de contato.", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    } */

}