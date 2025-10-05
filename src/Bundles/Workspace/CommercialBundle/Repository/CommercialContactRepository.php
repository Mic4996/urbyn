<?php

namespace App\Bundles\Workspace\CommercialBundle\Repository;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialContact;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialAccountContact>
 */
class CommercialContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialContact::class);
    }
}