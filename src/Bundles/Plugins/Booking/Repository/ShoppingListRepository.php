<?php

namespace App\Bundles\Plugins\Booking\Repository;

use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<ShoppingList>
 *
 * @method ShoppingList|null find($id, $lockMode = null, $lockVersion = null)
 * @method ShoppingList|null findOneBy(array $criteria, array $orderBy = null)
 * @method ShoppingList[]    findAll()
 * @method ShoppingList[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ShoppingListRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ShoppingList::class);
    }

    /**
     * Busca uma lista que corresponda aos critérios, priorizando a associação
     * com o USUÁRIO LOGADO e, como última opção, o identificador da sessão do VISITANTE.
     */
    public function findOneByUserOrSessionId(
        Booking $booking, 
        ?User $user,
        ?string $sessionId
    ): ?ShoppingList {

        // Tenta obter o pedido pelo USUÁRIO LOGADO (Prioridade Máxima)
        if ($user !== null) {
            $qb = $this->createQueryBuilder('sl');
            
            $qb
                ->where('sl.booking = :booking')
                ->andWhere('sl.customer = :user')
                ->setParameter('booking', $booking)
                ->setParameter('user', $user)
                ->setMaxResults(1);
            
            $list = $qb->getQuery()->getOneOrNullResult();
            
            if ($list !== null) {
                return $list;
            }
        }

        // Tenta obter a lista pelo id da sessão
        if ($sessionId !== null) {
            $qb = $this->createQueryBuilder('sl');
            
            $qb
                ->where('sl.booking = :booking')
                ->andWhere('sl.sessionId = :sessionId')
                // Garante que o pedido não está associado a nenhum usuário para evitar duplicidade
                ->andWhere('sl.customer IS NULL')
                ->setParameter('booking', $booking)
                ->setParameter('sessionId', $sessionId)
                ->setMaxResults(1);
            
            $list = $qb->getQuery()->getOneOrNullResult();
            
            if ($list !== null) {
                return $list;
            }
        }
        
        return null;
    }
}