<?php

namespace App\Bundles\SupportBundle\Repository;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TicketEvent>
 */
class TicketEventRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, TicketEvent::class);
    }

    /**
     * @return TicketEvent[]
     */
    public function findEventsSince(SupportTicket $ticket, \DateTimeInterface $timestamp): array
    {
        return $this->createQueryBuilder('e')
            ->where('e.ticket = :ticket')
            ->andWhere('e.createdAt > :timestamp')
            ->setParameter('ticket', $ticket)
            ->setParameter('timestamp', $timestamp)
            ->orderBy('e.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}