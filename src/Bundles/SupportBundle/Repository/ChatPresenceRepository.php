<?php

namespace App\Bundles\SupportBundle\Repository;

use App\Bundles\SupportBundle\Entity\ChatPresence;
use App\Bundles\SupportBundle\Entity\TicketEvent;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<TicketEvent>
 */
class ChatPresenceRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ChatPresence::class);
    }
}