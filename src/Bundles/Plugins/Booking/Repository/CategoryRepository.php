<?php

namespace App\Bundles\Plugins\Booking\Repository;

use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\Category;
use App\Entity\User;
use App\Enum\FavoriteTargetType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Category>
 */
class CategoryRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Category::class);
    }

    /**
     * Retorna as categorias principais (Roots) de um catálogo, 
     * já trazendo as subcategorias para evitar múltiplas queries.
     *
     * @return Category[]
     */
    public function findTreeByCatalog(Catalog $catalog): array
    {
        return $this->createQueryBuilder('c')
            ->leftJoin('c.subcategories', 's')
            ->addSelect('s')
            ->where('c.catalog = :catalog')
            ->andWhere('c.parent IS NULL')
            ->orderBy('c.name', 'ASC')
            ->addOrderBy('s.name', 'ASC')
            ->setParameter('catalog', $catalog)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna todas as categorias de um catálogo em uma lista flat,
     * útil para selects de formulários.
     */
    public function findAllByCatalog(Catalog $catalog): array
    {
        return $this->createQueryBuilder('c')
            ->where('c.catalog = :catalog')
            ->orderBy('c.name', 'ASC')
            ->setParameter('catalog', $catalog)
            ->getQuery()
            ->getResult();
    }

    /**
     * Busca categorias que possuem itens vinculados.
     * Útil para filtros no front-end que não mostram categorias vazias.
     */
    public function findNotEmptyByCatalog(Catalog $catalog): array
    {
        return $this->createQueryBuilder('c')
            ->innerJoin('c.items', 'i')
            ->where('c.catalog = :catalog')
            ->setParameter('catalog', $catalog)
            ->distinct()
            ->getQuery()
            ->getResult();
    }
}