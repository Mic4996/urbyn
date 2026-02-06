<?php

namespace App\Bundles\Core\Repository\Workspace;

use App\Bundles\Core\Entity\Workspace\SlugChangeHistory;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<SlugChangeHistory>
 */
class SlugChangeHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SlugChangeHistory::class);
    }

    public function getLast(WorkspaceProfile $workspaceProfile): ?SlugChangeHistory
    {
        return $this->createQueryBuilder('h')
            ->where('h.workspaceProfile = :workspaceProfile')
            ->setParameter('workspaceProfile', $workspaceProfile)
            ->orderBy('h.changedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function getPaginatedChanges(
        WorkspaceProfile $workspaceProfile,
        int $currentPage = 1, 
        int $limitRows = 8
    ): array {

        $queryBuilder = $this->createQueryBuilder('h')
            ->where('h.workspaceProfile = :workspaceProfile')
            ->setParameter('workspaceProfile', $workspaceProfile)
            ->orderBy('h.changedAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        $paginator = new Paginator($queryBuilder, true);

        $totalRows = count($paginator);
        $changes = iterator_to_array($paginator);

        return [
            'changes' => $changes,
            'totalRows' => $totalRows,
        ];
    }


/*     public function getByHandle(string $handle): ?CommercialHandleHistory
    {
        return $this->createQueryBuilder('phh')
            ->where('phh.handle = :handle')
            ->setParameter('handle', $handle)
            ->getQuery()
            ->getOneOrNullResult();
    } */

/*     public function getLastHandleHistory(CommercialAccount $commercialAccount): ?CommercialHandleHistory
    {
        return $this->createQueryBuilder('phh')
            ->where('phh.commercialAccount = :commercialAccount')
            ->setParameter('commercialAccount', $commercialAccount)
            ->orderBy('phh.changedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    } */

/*     public function getPaginatedHistory(
        CommercialAccount $commercialAccount,
        int $currentPage = 1, 
        int $limitRows = 10
        ): array {
        // Garante que os valores de página e limite sejam válidos
        $currentPage = max(1, $currentPage);
        $limitRows = max(1, $limitRows);

        // Calcula o offset para paginação
        $offset = ($currentPage - 1) * $limitRows;

        $history = $this->findHistoryByProfile($commercialAccount, $limitRows, $offset);
        $total = $this->countHistoryByProfile($commercialAccount);

        return [
            'history' => $history,
            'totalRows' => $total,
        ];
    } */

/*     private function findHistoryByProfile(CommercialAccount $commercialAccount, int $limitRows, int $offset): array
    {
        try {
            $qb = $this->createQueryBuilder('phh')
                ->where('phh.commercialAccount = :commercialAccount')
                ->setParameter('commercialAccount', $commercialAccount)
                ->orderBy('phh.changedAt', 'DESC')
                ->setMaxResults($limitRows)
                ->setFirstResult($offset);

            return $qb->getQuery()->getResult();
        } catch (\Exception $e) {
            $this->logError($e);
            return [];
        }
    } */

/*     private function countHistoryByProfile(CommercialAccount $commercialAccount): int
    {
        try {
            $qb = $this->createQueryBuilder('phh')
                ->select('COUNT(phh.id)')
                ->where('phh.commercialAccount = :commercialAccount')
                ->setParameter('commercialAccount', $commercialAccount);

            return (int) $qb->getQuery()->getSingleScalarResult();
        } catch (\Exception $e) {
            $this->logError($e);
            return 0;
        }
    } */
}