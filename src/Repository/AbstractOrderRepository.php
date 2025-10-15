<?php

namespace App\Repository;

use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Repositório central de pedidos (Order)
 * 
 * Responsável por manipular todas as consultas relacionadas a pedidos,
 * independentemente de qual plugin ou tipo de pedido originou o registro.
 *
 * @extends ServiceEntityRepository<AbstractOrder>
 */
class AbstractOrderRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AbstractOrder::class);
    }

    /**
     * Retorna todos os pedidos de um usuário.
     */
    public function findByUser(User $user): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna pedidos recentes de um usuário (para histórico resumido).
     */
    public function findRecentByUser(User $user, int $limit = 5): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.user = :user')
            ->setParameter('user', $user)
            ->orderBy('o.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna pedidos filtrados por status.
     */
    public function findByStatus(OrderStatus $status): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.status = :status')
            ->setParameter('status', $status)
            ->orderBy('o.id', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna todos os pedidos feitos dentro de um intervalo de datas.
     */
    public function findBetweenDates(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('o')
            ->andWhere('o.createdAt BETWEEN :start AND :end')
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->orderBy('o.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna o total gasto por um usuário.
     */
    public function getUserTotalSpent(User $user): float
    {
        return (float) $this->createQueryBuilder('o')
            ->select('SUM(o.total)')
            ->andWhere('o.user = :user')
            ->andWhere('o.status != :draft')
            ->setParameter('user', $user)
            ->setParameter('draft', OrderStatus::DRAFT)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Retorna a contagem total de pedidos (útil para dashboards).
     */
    public function countAll(): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Salva ou atualiza um pedido.
     */
    public function save(AbstractOrder $order, bool $flush = true): void
    {
        $this->_em->persist($order);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * Exclui um pedido (geralmente não usado para histórico real).
     */
    public function remove(AbstractOrder $order, bool $flush = true): void
    {
        $this->_em->remove($order);
        if ($flush) {
            $this->_em->flush();
        }
    }
}
