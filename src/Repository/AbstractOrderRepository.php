<?php

namespace App\Repository;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Enum\OrderStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, AbstractOrder::class);
    }

    public function findOverloadedSlots(
        WorkspaceProfile $seller, 
        int $maxPerSlot, 
        \DateTimeImmutable $startDate, 
        int $daysAhead
    ): array {
        if ($maxPerSlot <= 0) return [];

        $endDate = $startDate->modify("+$daysAhead days")->setTime(23, 59, 59);

        $qb = $this->createQueryBuilder('o')
            ->select("o.scheduledAt, o.scheduledEndAt, COUNT(o.id) as total")
            ->where('o.seller = :seller')
            ->andWhere('o.scheduleType = :type')
            ->andWhere('o.scheduledAt BETWEEN :start AND :end') // Filtro de período
            ->andWhere('o.status NOT IN (:excludedStatuses)')
            ->groupBy('o.scheduledAt, o.scheduledEndAt')
            ->having('COUNT(o.id) >= :maxLimit')
            ->setParameter('seller', $seller)
            ->setParameter('type', ScheduleType::SCHEDULED)
            ->setParameter('start', $startDate->setTime(0, 0, 0))
            ->setParameter('end', $endDate)
            ->setParameter('maxLimit', $maxPerSlot)
            ->setParameter('excludedStatuses', [
                OrderStatus::CANCELED, 
                OrderStatus::DRAFT,
                OrderStatus::REJECTED_END_ESPEDIENT,
                OrderStatus::REJECTED_NO_STOCK,
                OrderStatus::COMPLETED
            ]);

        $results = $qb->getQuery()->getResult();

        $unavailable = [];
        foreach ($results as $row) {
            $start = $row['scheduledAt'];
            $end = $row['scheduledEndAt'];

            if ($start instanceof \DateTimeInterface && $end instanceof \DateTimeInterface) {
                $unavailable[] = $start->format('Y-m-d') . '|' . $start->format('H:i') . ' - ' . $end->format('H:i');
            }
        }

        return $unavailable;
    }

    public function countActiveOrdersByLogistics(WorkspaceProfile $seller): array
    {
        $activeStatuses = [
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::CONFIRMED,
            OrderStatus::PAID,
            OrderStatus::PROCESSING,
            OrderStatus::READY,
            OrderStatus::DELIVERING
        ];

        $results = $this->createQueryBuilder('o')
            ->select('o.deliveryType, COUNT(o.id) as total')
            ->where('o.seller = :seller')
            ->andWhere('o.status IN (:statuses)')
            ->groupBy('o.deliveryType')
            ->setParameter('seller', $seller)
            ->setParameter('statuses', $activeStatuses)
            ->getQuery()
            ->getResult();

        $stats = [DeliveryType::DELIVERY->value => 0, DeliveryType::PICKUP->value => 0];
        foreach ($results as $row) {
            $type = $row['deliveryType'] instanceof DeliveryType ? $row['deliveryType']->value : $row['deliveryType'];
            if (isset($stats[$type])) {
                $stats[$type] = (int) $row['total'];
            }
        }

        return $stats;
    }

    /**
     * Verifica se existem pedidos pendentes para um método de pagamento específico (Enum).
     */
    public function hasPendingOrdersBySpecificMethod(
        WorkspaceProfile $seller, 
        PaymentMethod $method, 
        array $statuses
    ): bool {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.seller = :seller')
            ->andWhere('o.paymentMethod = :method')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('seller', $seller)
            ->setParameter('method', $method->value) // Usamos o value do Enum
            ->setParameter('statuses', $statuses);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    public function findExpiredOrdersForMaintenance(): array
    {
        $now = new \DateTime();

        return $this->createQueryBuilder('o')
            ->where('(
                o.status = :awaitingConfirmation AND (
                    (o.scheduleType = :immediate AND o.scheduledAt <= :now) OR 
                    (o.scheduleType = :scheduled AND o.scheduledAt <= :now)
                )
            )')
            ->orWhere('(
                o.status = :awaitingPayment AND 
                o.scheduledAt <= :now
            )')
            ->setParameter('awaitingConfirmation', OrderStatus::AWAITING_CONFIRMATION)
            ->setParameter('awaitingPayment', OrderStatus::AWAITING_PAYMENT)
            ->setParameter('immediate', ScheduleType::IMMEDIATE)
            ->setParameter('scheduled', ScheduleType::SCHEDULED)
            ->setParameter('now', $now)
            ->getQuery()
            ->getResult();
    }

    public function findExpiredUnconfirmedOrders(): array
    {
        $now = new \DateTime();

        return $this->createQueryBuilder('o')
            // Apenas pedidos que ainda dependem da ação do lojista
            ->where('o.status = :status')
            ->setParameter('status', OrderStatus::AWAITING_CONFIRMATION)

            // Lógica de Expiração
            ->andWhere('
                (
                    o.scheduleType = :immediate AND 
                    o.scheduledAt <= :now
                ) 
                OR 
                (
                    o.scheduleType = :scheduled AND 
                    o.scheduledAt <= :now
                )
            ')
            ->setParameter('immediate', ScheduleType::IMMEDIATE)
            ->setParameter('scheduled', ScheduleType::SCHEDULED)
            ->setParameter('now', $now)
            
            ->getQuery()
            ->getResult();
    }

    /**
     * Verifica se existe pedidos não concluidos
     */
    public function hasPendingOrders(WorkspaceProfile $seller, ?string $appType = null): bool
    {
        $qb = $this->createQueryBuilder('o')
            ->select('o.id')
            ->where('o.seller = :seller')
            ->andWhere('o.status NOT IN (:statuses)');

        if ($appType) {
            // O $appType deve ser o nome da classe ou o alias do DiscriminatorMap
            $qb->andWhere('o INSTANCE OF :appType')
            ->setParameter('appType', $appType);
        }

        $qb->setParameter('seller', $seller)
        ->setParameter('statuses', [
                OrderStatus::DRAFT,
                OrderStatus::COMPLETED,
                OrderStatus::CANCELED,
                OrderStatus::REJECTED_NO_STOCK,
                OrderStatus::REJECTED_END_ESPEDIENT  
        ])
        ->setMaxResults(1);

        return $qb->getQuery()->getOneOrNullResult() !== null;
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
            ->andWhere('o.paymentFlow = :onlineMethod') 
            ->setParameter('seller', $seller)
            ->setParameter('statuses', $blockingStatuses)
            ->setParameter('onlineMethod', PaymentFlow::ONLINE->value);

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }

    /**
     * Verifica se existem pedidos pendentes para um fluxo de pagamento específico (PaymentFlow).
     */
    public function hasPendingOrdersByFlow(WorkspaceProfile $seller, PaymentFlow $flow, array $statuses): bool
    {
        $qb = $this->createQueryBuilder('o')
            ->select('COUNT(o.id)')
            ->where('o.seller = :seller')
            ->andWhere('o.paymentFlow = :flow')
            ->andWhere('o.status IN (:statuses)')
            ->setParameter('seller', $seller)
            ->setParameter('flow', $flow->value)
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
    public function getPaginatedOrders(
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
    
}
