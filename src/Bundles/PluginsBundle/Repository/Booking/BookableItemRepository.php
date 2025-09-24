<?php

namespace App\Bundles\PluginsBundle\Repository\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BookableItem>
 */
class BookableItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookableItem::class);
    }

    public function getPaginatedItems(
        Catalog $catalog,
        int $currentPage = 1, 
        int $limitRows = 8,
        bool $isAvailable = true
    ): array {
        $queryBuilder = $this->createQueryBuilder('i')
            ->where('i.catalog = :catalog')
            ->andWhere('i.isAvailable = :isAvailable')
            ->setParameter('isAvailable', $isAvailable)
            ->setParameter('catalog', $catalog)
            ->orderBy('i.updatedAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        // Usa o Paginator do Doctrine
        $paginator = new Paginator($queryBuilder, true);

        $totalRows = count($paginator);
        $items = iterator_to_array($paginator);

        return [
            'items' => $items,
            'totalRows' => $totalRows,
        ];
    }

    /**
     * Salva um item reservável no banco de dados.
     * @param BookableItem $bookableItem A entidade BookableItem a ser salva.
     * @param bool $flush Se deve ou não dar flush no EntityManager.
     * @return void
     */
    public function save(BookableItem $bookableItem, bool $flush = false): void
    {
        $this->getEntityManager()->persist($bookableItem);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove um item reservável do banco de dados.
     * @param BookableItem $bookableItem A entidade BookableItem a ser removida.
     * @param bool $flush Se deve ou não dar flush no EntityManager.
     * @return void
     */
    public function remove(BookableItem $bookableItem, bool $flush = false): void
    {
        $this->getEntityManager()->remove($bookableItem);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @return BookableItem[]
     */
    public function findByWorkspaceProfile(CommercialAccount $commercialAccount): array
    {
        return $this->createQueryBuilder('b')
            ->andWhere('b.workspace = :commercialAccount')
            ->setParameter('commercialAccount', $commercialAccount)
            ->orderBy('b.name', 'ASC')
            ->getQuery()
            ->getResult();
    }
    
}