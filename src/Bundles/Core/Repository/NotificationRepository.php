<?php

namespace App\Bundles\Core\Repository;

use App\Bundles\Core\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    public function deleteOldNotifications(int $days): int
    {
        $date = new \DateTimeImmutable("-{$days} days");

        return $this->createQueryBuilder('n')
            ->delete()
            ->where('n.createdAt < :date')
            ->setParameter('date', $date)
            ->getQuery()
            ->execute();
    }

    public function deleteByOwner(string $ownerType, int $ownerId): void
    {
        $this->createQueryBuilder('n')
            ->delete()
            ->where('n.ownerType = :ownerType')
            ->andWhere('n.ownerId = :ownerId')
            ->setParameter('ownerType', $ownerType)
            ->setParameter('ownerId', $ownerId)
            ->getQuery()
            ->execute();
    }

    /**
     * Marca todas as notificações de um usuário (e opcionalmente de seu workspace) como lidas.
     */
    public function markAllAsRead(int $userId, ?int $workspaceId = null): void
    {
        $qb = $this->createQueryBuilder('n')
            ->update()
            ->set('n.isRead', ':true')
            ->setParameter('true', true)
            ->where('n.isRead = :false')
            ->setParameter('false', false);

        $orX = $qb->expr()->orX();
        
        // Condição para User
        $orX->add($qb->expr()->andX(
            $qb->expr()->eq('n.ownerType', ':typeUser'),
            $qb->expr()->eq('n.ownerId', ':userId')
        ));
        $qb->setParameter('typeUser', Notification::OWNER_USER);
        $qb->setParameter('userId', $userId);

        // Condição para Workspace
        if ($workspaceId) {
            $orX->add($qb->expr()->andX(
                $qb->expr()->eq('n.ownerType', ':typeWs'),
                $qb->expr()->eq('n.ownerId', ':wsId')
            ));
            $qb->setParameter('typeWs', Notification::OWNER_WORKSPACE);
            $qb->setParameter('wsId', $workspaceId);
        }

        $qb->andWhere($orX)->getQuery()->execute();
    }

    /**
     * Conta o número de notificações não lidas para um proprietário específico
     */
    public function countUnread(int $ownerId, string $ownerType = Notification::OWNER_WORKSPACE): int
    {
        return (int) $this->createQueryBuilder('n')
            ->select('count(n.id)')
            ->where('n.ownerId = :id')
            ->andWhere('n.ownerType = :type')
            ->andWhere('n.isRead = false')
            ->setParameter('id', $ownerId)
            ->setParameter('type', $ownerType)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Busca as notificações mais recentes para uma lista de alvos.
     * @return Notification[]
     */
    public function findRecentForOwners(array $owners, ?bool $isRead = null, int $limit = 9): array
    {
        $qb = $this->createQueryBuilder('n');
        
        // Agrupamos os donos em um OR
        $orX = $qb->expr()->orX();
        foreach ($owners as $index => $owner) {
            $orX->add($qb->expr()->andX(
                $qb->expr()->eq('n.ownerType', ":type_$index"),
                $qb->expr()->eq('n.ownerId', ":id_$index")
            ));
            
            $qb->setParameter("type_$index", $owner['type']);
            $qb->setParameter("id_$index", $owner['id']);
        }

        $qb->andWhere($orX);

        // Aplicamos o filtro de leitura apenas se não for nulo
        // Se isRead for null, trazemos todas. Se for true/false, filtramos.
        if ($isRead !== null) {
            $qb->andWhere('n.isRead = :isRead')
               ->setParameter('isRead', $isRead);
        }

        return $qb->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna notificações paginadas para uma lista de donos.
     */
    public function getPaginatedNotifications(array $owners, int $currentPage, int $limitRows): array
    {
        $qb = $this->createQueryBuilder('n');

        if (empty($owners)) {
            return ['notifications' => [], 'totalRows' => 0, 'totalPages' => 0];
        }

        $orX = $qb->expr()->orX();
        foreach ($owners as $index => $owner) {
            $orX->add($qb->expr()->andX(
                $qb->expr()->eq('n.ownerType', ":type_$index"),
                $qb->expr()->eq('n.ownerId', ":id_$index")
            ));
            $qb->setParameter("type_$index", $owner['type']);
            $qb->setParameter("id_$index", $owner['id']);
        }

        $qb->andWhere($orX)
        ->orderBy('n.createdAt', 'DESC')
        ->setFirstResult(max(0, ($currentPage - 1) * $limitRows))
        ->setMaxResults($limitRows);

        $paginator = new Paginator($qb); // Default fetch join collection é false se não houver joins

        $totalRows = count($paginator);
        
        return [
            'notifications' => iterator_to_array($paginator),
            'totalRows'     => $totalRows,
            'totalPages'    => (int) ceil($totalRows / $limitRows),
            'currentPage'   => $currentPage
        ];
    }
}