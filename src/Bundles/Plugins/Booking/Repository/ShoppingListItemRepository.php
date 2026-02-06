<?php

namespace App\Bundles\Plugins\Booking\Repository;

use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingListItem>
 *
 * @method ShoppingListItem|null find($id, $lockMode = null, $lockVersion = null)
 * @method ShoppingListItem|null findOneBy(array $criteria, array $orderBy = null)
 * @method ShoppingListItem[]    findAll()
 * @method ShoppingListItem[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ShoppingListItemRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShoppingListItem::class);
    }

    /**
     * Verifica se um item específico está presente em qualquer lista de compras 
     * vinculada a um Booking específico.
     */
    public function isItemInAnyList(Item $item, Booking $booking): bool
    {
        return (bool) $this->createQueryBuilder('sli')
            ->select('COUNT(sli.id)')
            ->innerJoin('sli.shoppingList', 'sl')
            ->where('sli.item = :item')
            ->andWhere('sl.booking = :booking')
            ->setParameter('item', $item)
            ->setParameter('booking', $booking)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /** 
     * Verifica se um determinado Item está presente em alguma ShoppingList associada a um usuário (logado)
     * ou a um ID de sessão (não logado).
     *
     * @param Item $item O item a ser verificado.
     * @param User|null $user O usuário logado (se houver).
     * @param string|null $sessionId O ID da sessão para usuários não logados (se houver).
     * @return bool Retorna true se o item for encontrado em uma ShoppingList, false caso contrário.
     
    */
    public function isItemInShoppingList(Item $item, ?User $user, ?string $sessionId): bool
    {
        $qb = $this->createQueryBuilder('sli')
            ->select('COUNT(sli.id)')
            ->innerJoin('sli.shoppingList', 'sl')
            ->where('sli.item = :item');

        if ($user) {
            // Prioridade: Se logado, busca pelo cliente
            $qb->andWhere('sl.customer = :customer')
            ->setParameter('customer', $user);
        } elseif ($sessionId) {
            // Se não logado, busca pelo ID da sessão (cookie)
            $qb->andWhere('sl.sessionId = :sessionId')
            ->setParameter('sessionId', $sessionId);
        } else {
            return false;
        }

        $qb->setParameter('item', $item);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}