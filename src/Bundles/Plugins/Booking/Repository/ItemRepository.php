<?php

namespace App\Bundles\Plugins\Booking\Repository;

use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Entity\User;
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
        bool $excludeFeatured = false,
        ?User $currentUser = null
    ): array {

        $queryBuilder = $this->createQueryBuilder('i')
            ->leftJoin('i.category', 'c') // Faz o join uma única vez aqui
            ->addSelect('c') // já traz os dados da categoria p/ evitar lazy loading
            ->addSelect('(SELECT COUNT(f1.id) FROM App\Entity\UserFavorite f1 WHERE f1.targetId = i.id AND f1.targetType = :typeProduct) as totalFavorites')
            ->where('i.catalog = :catalog')
            ->setParameter('catalog', $catalog)
            ->setParameter('typeProduct', 'product');

        if ($excludeFeatured) {
            $queryBuilder->andWhere($queryBuilder->expr()->orX(
                'i.category IS NULL',
                'c.featured = :isNotFeatured'
            ))->setParameter('isNotFeatured', false);
        }

        if ($currentUser) {
            $queryBuilder
                ->addSelect('CASE WHEN (SELECT COUNT(f2.id) FROM App\Entity\UserFavorite f2 WHERE f2.targetId = i.id AND f2.targetType = :typeProduct AND f2.user = :currentUser) > 0 THEN true ELSE false END as isFavorited')
                ->setParameter('currentUser', $currentUser);
        } else {
            $queryBuilder->addSelect('0 as isFavorited');
        }

        if ($categoryId) {
            $queryBuilder->andWhere('c.id = :categoryId')
                        ->setParameter('categoryId', $categoryId);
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

        $results = $queryBuilder->getQuery()->getResult();

        $items = [];
        foreach ($results as $result) {
            $item = $result[0];
            $item->totalFavorites = (int) ($result['totalFavorites'] ?? 0);
            $item->isFavorited = (bool) ($result['isFavorited'] ?? false);
            $items[] = $item;
        }

        // Para o Paginator funcionar com campos extra, usamos o count original
        $totalRows = count(new Paginator($queryBuilder->setFirstResult(0)->setMaxResults(null), true));

        return [
            'items' => $items,
            'totalRows' => $totalRows,
        ];
    }

    public function findOneWithFavorites(string $slug, Catalog $catalog, ?User $user = null): ?Item
    {
        $qb = $this->createQueryBuilder('i')
            ->addSelect('(SELECT COUNT(f1.id) FROM App\Entity\UserFavorite f1 WHERE f1.targetId = i.id AND f1.targetType = :typeProduct) as totalFavorites')
            ->where('i.slug = :slug')
            ->andWhere('i.catalog = :catalog')
            ->setParameter('slug', $slug)
            ->setParameter('catalog', $catalog)
            ->setParameter('typeProduct', 'product');

        if ($user) {
            $qb->addSelect('CASE WHEN (SELECT COUNT(f2.id) FROM App\Entity\UserFavorite f2 WHERE f2.targetId = i.id AND f2.targetType = :typeProduct AND f2.user = :user) > 0 THEN true ELSE false END as isFavorited')
            ->setParameter('user', $user);
        } else {
            $qb->addSelect('false as isFavorited');
        }

        $result = $qb->getQuery()->getOneOrNullResult();

        if ($result && is_array($result)) {
            $item = $result[0];
            $item->totalFavorites = (int) $result['totalFavorites'];
            $item->isFavorited = (bool) $result['isFavorited'];
            return $item;
        }

        return $result; // Retorna a Entity ou null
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