<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Repository;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialHandleHistory;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialHandleHistory>
 */
class CommercialHandleHistoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialHandleHistory::class);
    }


    /**
     * Obtem um histórico pelo handle.
     * 
     * @param string $handle O handle.
     * @return CommercialHandleHistory|null
     */
    public function getByHandle(string $handle): ?CommercialHandleHistory
    {
        return $this->createQueryBuilder('phh')
            ->where('phh.handle = :handle')
            ->setParameter('handle', $handle)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Obtém o último histórico de handle para um perfil.
     * 
     * @param CommercialAccount $commercialAccount
     * @return CommercialHandleHistory|null
     */
    public function getLastHandleHistory(CommercialAccount $commercialAccount): ?CommercialHandleHistory
    {
        return $this->createQueryBuilder('phh')
            ->where('phh.commercialAccount = :commercialAccount')
            ->setParameter('commercialAccount', $commercialAccount)
            ->orderBy('phh.changedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Obtém o histórico de handle paginado.
     * 
     * @param CommercialAccount $commercialAccount
     * @param int $currentPage A página atual.
     * @param int $limitRows O limite de registros.
     * @return array
     */
    public function getPaginatedHistory(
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
    }

    /**
     * Busca histórico de handle por perfil.
     * 
     * @param CommercialAccount $commercialAccount
     * @param int $limitRows O limite de registros.
     * @param int $offset O offset para paginação.
     * @return array
     */
    private function findHistoryByProfile(CommercialAccount $commercialAccount, int $limitRows, int $offset): array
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
    }

    /**
     * Conta histórico de handle por perfil.
     * 
     * @param CommercialAccount $commercialAccount
     * @return int
     */
    private function countHistoryByProfile(CommercialAccount $commercialAccount): int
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
    }
}