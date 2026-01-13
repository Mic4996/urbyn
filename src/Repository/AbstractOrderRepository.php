<?php

namespace App\Repository;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\Pagination\Paginator;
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
    public function __construct(ManagerRegistry $registry, private readonly EntityManagerInterface $em)
    {
        parent::__construct($registry, AbstractOrder::class);
    }

    /**
     * Verifica se existem pedidos pendentes para um gateway específico de um vendedor.
     */
    public function hasPendingOrdersForGateway(
        WorkspaceProfile $seller,
        array $blockingStatuses
    ): bool {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.seller = :seller')
            ->andWhere('o.status IN (:statuses)')
            // Filtro crucial: Apenas pedidos que dependem do processamento online
            ->andWhere('o.paymentMethod = :onlineMethod') 
            ->setParameter('seller', $seller)
            ->setParameter('statuses', $blockingStatuses)
            ->setParameter('onlineMethod', \App\Enum\PaymentMethod::ONLINE->value);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Verifica se existem pedidos pendentes para um método de pagamento específico de um vendedor.
     */
    public function hasPendingOrdersByMethodType(WorkspaceProfile $seller, PaymentMethod $method, array $statuses): bool
    {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.seller = :seller')
            ->andWhere('o.paymentMethod = :method')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('seller', $seller)
            ->setParameter('method', $method->value)
            ->setParameter('statuses', $statuses);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Encontra rascunhos expirados antes de uma data específica.
     *
     * @param \DateTimeImmutable $expirationDate A data limite para considerar um rascunho como expirado.
     * @return AbstractOrder[] Lista de pedidos que são rascunhos expirados.
     */
    public function findExpiredDrafts(\DateTimeImmutable $expirationDate): array
    {
        return $this->createQueryBuilder('o')
            ->where('o.status = :status')
            ->andWhere('o.updatedAt < :expirationDate')
            ->setParameter('status', OrderStatus::DRAFT) 
            ->setParameter('expirationDate', $expirationDate)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna uma lista paginada de compras de um usuário, excluindo pedidos com status DRAFT.
     *
     * @param User $user O usuário cujas compras serão buscadas.
     * @param int $currentPage O número da página atual (começando em 1).
     * @param int $limitRows O número máximo de resultados por página.
     * @return array Um array contendo as compras, total de linhas, total de páginas e a página atual.
     */
    public function getPurchases(
        User $user,
        int $currentPage = 1, 
        int $limitRows = 8
    ): array {
        $queryBuilder = $this->createQueryBuilder('p')
            ->where('p.user = :user')
            ->andWhere('p.status != :draftStatus')
            ->setParameter('user', $user)
            ->setParameter('draftStatus', OrderStatus::DRAFT)
            ->orderBy('p.createdAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        $paginator = new Paginator($queryBuilder, true);

        $totalRows = count($paginator);
        $purchases = iterator_to_array($paginator);
        $totalPages = (int) ceil($totalRows / $limitRows);

        return [
            'purchases' => $purchases,
            'totalRows' => $totalRows,
            'totalPages' => $totalPages
        ];
    }

    /**
     * Retorna uma lista paginada de pedidos de um vendedor, excluindo pedidos com status DRAFT.
     *
     * @param WorkspaceProfile $seller O perfil do vendedor cujos pedidos serão buscados.
     * @param int $currentPage O número da página atual (começando em 1).
     * @param int $limitRows O número máximo de resultados por página.
     * @return array Um array contendo os pedidos, total de linhas e total de páginas.
     */
    public function getOrdersBySeller(
        WorkspaceProfile $seller,
        int $currentPage = 1, 
        int $limitRows = 8
    ): array {
        $queryBuilder = $this->createQueryBuilder('o')
            ->where('o.seller = :seller')
            ->andWhere('o.status != :draftStatus')
            ->setParameter('seller', $seller)
            ->setParameter('draftStatus', OrderStatus::DRAFT)
            ->orderBy('o.createdAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        $paginator = new Paginator($queryBuilder, true);

        $totalRows = count($paginator);
        $orders = iterator_to_array($paginator);
        $totalPages = (int) ceil($totalRows / $limitRows);

        return [
            'orders' => $orders,
            'totalRows' => $totalRows,
            'totalPages' => $totalPages
        ];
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
     * Retorna a contagem de ações pendentes para um perfil de workspace (vendedor).
     */
    public function countPendingActions(WorkspaceProfileInterface $profile): int
    {
        return (int) $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.seller = :seller')
            ->andWhere('o.status = :status')
            ->setParameter('seller', $profile)
            ->setParameter('status', OrderStatus::AWAITING_CONFIRMATION)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Salva ou atualiza um pedido.
     */
    public function save(AbstractOrder $order, bool $flush = true): void
    {
        $this->em->persist($order);
        if ($flush) {
            $this->em->flush();
        }
    }

    /**
     * Exclui um pedido (geralmente não usado para histórico real).
     */
    public function remove(AbstractOrder $order, bool $flush = true): void
    {
        $this->em->remove($order);
        if ($flush) {
            $this->em->flush();
        }
    }
}
