<?php
// src/Bundles/CoreBundle/Repository/NotificationRepository.php

namespace App\Bundles\CoreBundle\Repository;

use App\Bundles\CoreBundle\Entity\Notification;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

class NotificationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Notification::class);
    }

    /**
     * Busca notificações não lidas para um Workspace específico
     */
/*     public function findUnreadByWorkspace(int $workspaceId, int $limit = 5): array
    {
        return $this->createQueryBuilder('n')
            ->andWhere('n.ownerType = :type')
            ->andWhere('n.ownerId = :id')
            ->andWhere('n.isRead = :isRead')
            ->setParameter('type', Notification::OWNER_WORKSPACE)
            ->setParameter('id', $workspaceId)
            ->setParameter('isRead', false)
            ->orderBy('n.createdAt', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    } */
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