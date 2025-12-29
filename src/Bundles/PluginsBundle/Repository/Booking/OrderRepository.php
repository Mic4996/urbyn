<?php

namespace App\Bundles\PluginsBundle\Repository\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BookingOrder>
 *
 * @method BookingOrder|null find($id, $lockMode = null, $lockVersion = null)
 * @method BookingOrder|null findOneBy(array $criteria, array $orderBy = null)
 * @method BookingOrder[]    findAll()
 * @method BookingOrder[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class OrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookingOrder::class);
    }

    /**
     * Busca um pedido por catálogo, usuário ou guestIdentifier, filtrando por uma lista de status.
     *
     * @param OrderStatus[] $statuses Lista de status permitidos (enum).
     * @param Catalog $catalog Catálogo relacionado ao pedido.
     * @param User|null $user Usuário autenticado, se houver.
     * @param string|null $guestId Identificador de convidado, se houver.
     *
     * @return BookingOrder|null O pedido encontrado ou null se não houver correspondência.
     */
    public function findOneByUserOrGuestIdentifierAndStatuses(
        array $statuses,
        Catalog $catalog,
        ?User $user,
        ?string $guestId
    ): ?BookingOrder
    {
        $qb = $this->createQueryBuilder('o')
            ->andWhere('o.catalog = :catalog')
            ->setParameter('catalog', $catalog)
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('statuses', array_map(fn($s) => $s->value, $statuses))
            ->setMaxResults(1);

        if ($user) {
            $qb->andWhere('o.user = :user')
            ->setParameter('user', $user);
        } elseif ($guestId) {
            $qb->andWhere('o.guestIdentifier = :guestId')
            ->setParameter('guestId', $guestId);
        } else {
            return null; // sem identificação
        }

        return $qb->getQuery()->getOneOrNullResult();
    }

    /**
     * Busca um pedido que corresponda aos critérios, priorizando a associação
     * com o USUÁRIO LOGADO e, como última opção, o identificador de VISITANTE.
     *
     * @param OrderStatus $status O status desejado para o pedido.
     * @param Catalog $catalog O catálogo associado ao pedido.
     * @param User|null $user A entidade User (se logado).
     * @param string|null $guestId O identificador de visitante (se não logado).
     * @return BookingOrder|null O pedido encontrado ou null.
     */
    public function findOneByUserOrGuestIdentifier(
        OrderStatus $status,
        Catalog $catalog, 
        ?User $user,
        ?string $guestId
    ): ?BookingOrder {
        // Tenta obter o pedido pelo USUÁRIO LOGADO (Prioridade Máxima)
        if ($user !== null) {
            $qb = $this->createQueryBuilder('o');
            
            $qb
                ->where('o.status = :status')
                ->andWhere('o.catalog = :catalog')
                ->andWhere('o.user = :user')
                ->setParameter('status', $status)
                ->setParameter('catalog', $catalog)
                ->setParameter('user', $user)
                ->setMaxResults(1);
            
            $order = $qb->getQuery()->getOneOrNullResult();
            
            if ($order !== null) {
                return $order;
            }
        }

        // Tenta obter o pedido pelo IDENTIFICADOR DE VISITANTE (Última Opção)
        if ($guestId !== null) {
            $qb = $this->createQueryBuilder('o');
            
            $qb
                ->where('o.status = :status')
                ->andWhere('o.catalog = :catalog')
                ->andWhere('o.guestIdentifier = :guestId')
                // Garante que o pedido não está associado a nenhum usuário para evitar duplicidade
                ->andWhere('o.user IS NULL') 
                ->setParameter('status', $status)
                ->setParameter('catalog', $catalog)
                ->setParameter('guestId', $guestId)
                ->setMaxResults(1);
            
            $order = $qb->getQuery()->getOneOrNullResult();
            
            if ($order !== null) {
                return $order;
            }
        }
        
        return null;
    }
}