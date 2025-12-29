<?php

namespace App\Bundles\PluginsBundle\Repository\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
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
        ?BookingOrder $order = null,
        int $currentPage = 1, 
        int $limitRows = 8,
        // bool $isAvailable = true, // Removido, será gerenciado pelo if/else na lógica
        ?string $searchQuery = null // NOVO PARÂMETRO
    ): array {
        $queryBuilder = $this->createQueryBuilder('i')
            ->where('i.catalog = :catalog')
            ->setParameter('catalog', $catalog);

        // ----------------------------------------------------
        // LÓGICA DE BUSCA (Permanece como uma condição AND)
        // ----------------------------------------------------
        if ($searchQuery) {
            $queryBuilder
                ->andWhere('i.name LIKE :searchQuery OR i.description LIKE :searchQuery')
                ->setParameter('searchQuery', '%' . $searchQuery . '%');
        }

        // ----------------------------------------------------
        // LÓGICA DE DISPONIBILIDADE CONDICIONAL (AGORA ENCAPSULADA)
        // ----------------------------------------------------

        // Começamos com a condição básica de disponibilidade
        $availabilityCondition = $queryBuilder->expr()->eq('i.isAvailable', ':isAvailable');
        $queryBuilder->setParameter('isAvailable', true);

        // Adicionamos a exceção do carrinho APENAS se houver um carrinho
        if ($order !== null) {
            $itemIds = $order->getItems()->map(function (OrderItem $orderItem) {
                return $orderItem->getBookableItem()->getId();
            })->toArray();

            if (!empty($itemIds)) {
                // A exceção é: OU o ID do item está na lista
                $exceptionCondition = $queryBuilder->expr()->in('i.id', ':orderItemIds');
                $queryBuilder->setParameter('orderItemIds', $itemIds);
                
                // Usamos expr()->orX() para criar (disponível OU no carrinho)
                $finalCondition = $queryBuilder->expr()->orX(
                    $availabilityCondition,
                    $exceptionCondition
                );

                // Adicionamos TODA a condição como um AND à query principal
                $queryBuilder->andWhere($finalCondition);

            } else {
                // Se houver Order, mas a lista de IDs estiver vazia, apenas aplica a condição básica
                $queryBuilder->andWhere($availabilityCondition);
            }
        } else {
            // Se não houver Order, apenas aplica a condição básica
            $queryBuilder->andWhere($availabilityCondition);
        }
        
        // ----------------------------------------------------
        // Parâmetros finais (Paginação)
        // ----------------------------------------------------
        $queryBuilder
            ->orderBy('i.createdAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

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