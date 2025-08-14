<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service\BusinessProfile;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialHandleHistory;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialHandleHistoryRepository;
use App\Exception\UserFacingException;
use App\Helper\RequestHelper;
use App\Service\SmartSlugGenerator;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;

class CommercialHandleService
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly CommercialHandleHistoryRepository $handleHistoryRepository,
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly SmartSlugGenerator $slugGenerator,
        private readonly EntityManagerInterface $em
    ) {}

    public function getHandleHistoryByHandle(string $handle): ?CommercialHandleHistory {
        return $this->handleHistoryRepository->findOneBy(['handle' => $handle]);
    }

    public function update(FormInterface $form, CommercialAccount $commercialAccount): void 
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
    }

    /**
     * Obtém o histórico de handle paginado.
     * 
     * @param CommercialAccount $commercialAccount
     * @param Request $request A requisição.
     * @return array
     */
    public function getPaginatedHistory(CommercialAccount $commercialAccount, Request $request): array {

        // Obter dados de paginação
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        $result = $this->handleHistoryRepository->getPaginatedHistory($commercialAccount, $currentPage, $limitRows);

        // Atualizar dados de paginação
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = (int) ceil($result['totalRows'] / $pagination['limitRows']);

        // merge result com pagination
        return array_merge($result, ['pagination' => $pagination]);
    }

    /**
     * Obtém o último histórico de handle.
     * 
     * @param CommercialAccount $commercialAccount
     * @return CommercialHandleHistory|null
     */
    public function getLastHandleByProfile(CommercialAccount $commercialAccount): ?CommercialHandleHistory {
        return $this->handleHistoryRepository->getLastHandleHistory($commercialAccount);
    }
}