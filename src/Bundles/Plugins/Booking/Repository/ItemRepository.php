<?php

namespace App\Bundles\Plugins\Booking\Repository;

use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\OrderItem;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Item>
 */
class ItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Item::class);
    }

    public function getPaginatedItems(
        Catalog $catalog,
        ?ShoppingList $list = null,
        int $currentPage = 1, 
        int $limitRows = 8,
        ?bool $isAvailable = true,
        ?string $searchQuery = null,
        ?int $categoryId = null,
        bool $excludeFeatured = false
    ): array {

        $queryBuilder = $this->createQueryBuilder('i')
            ->where('i.catalog = :catalog')
            ->setParameter('catalog', $catalog);

        // LÓGICA DE EXCLUSÃO DE DESTAQUES ---
        // Se estivermos na Home limpa, removemos itens de categorias "featured"
        if ($excludeFeatured) {
            $queryBuilder->innerJoin('i.category', 'c')
                ->andWhere('c.featured = :isNotFeatured')
                ->setParameter('isNotFeatured', false);
        }

        // Filtro de Categoria Específica
        if ($categoryId) {
            // Se já fizemos o join acima, não precisamos fazer de novo
            if (!$excludeFeatured) {
                $queryBuilder->andWhere('i.category = :categoryId');
            } else {
                $queryBuilder->andWhere('c.id = :categoryId');
            }
            $queryBuilder->setParameter('categoryId', $categoryId);
        }

        // Busca textual
        if ($searchQuery) {
            $queryBuilder
                ->andWhere('(i.name LIKE :searchQuery OR i.description LIKE :searchQuery)')
                ->setParameter('searchQuery', '%' . $searchQuery . '%');
        }

        // Lógica de Disponibilidade (Somente se não for NULL)
        if ($isAvailable !== null) {
            $availabilityCondition = $queryBuilder->expr()->eq('i.isAvailable', ':isAvailable');
            $queryBuilder->setParameter('isAvailable', $isAvailable);

            // Se houver lista, aplicamos a exceção (OU está disponível OU já está na lista)
            if ($list !== null) {
                $itemIds = $list->getItems()->map(fn(ShoppingListItem $li) => $li->getItem()->getId())->toArray();

                if (!empty($itemIds)) {
                    $queryBuilder->andWhere(
                        $queryBuilder->expr()->orX(
                            $availabilityCondition,
                            $queryBuilder->expr()->in('i.id', ':itemIds')
                        )
                    )->setParameter('itemIds', $itemIds);
                } else {
                    $queryBuilder->andWhere($availabilityCondition);
                }
            } else {
                $queryBuilder->andWhere($availabilityCondition);
            }
        }

        // Paginação e Ordenação
        $queryBuilder
            ->orderBy('i.createdAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        $paginator = new Paginator($queryBuilder, true);
        $totalRows = count($paginator);

        return [
            'items' => iterator_to_array($paginator),
            'totalRows' => $totalRows,
        ];
    }

    /**
     * Retorna itens de forma simplificada para componentes de atalho (Shortcuts).
     */
    public function getShortcutItems(
        Catalog $catalog,
        int $limit = 4,
        bool $onlyAvailable = true
    ): array {
        $qb = $this->createQueryBuilder('i')
            ->where('i.catalog = :catalog')
            ->setParameter('catalog', $catalog)
            ->orderBy('i.createdAt', 'DESC')
            ->setMaxResults($limit);

        if ($onlyAvailable) {
            $qb->andWhere('i.isAvailable = :isAvailable')
            ->setParameter('isAvailable', true);
        }

        return $qb->getQuery()->getResult();
    }
    
}