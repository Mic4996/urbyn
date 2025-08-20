<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Repository;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialDailyHour;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialDailyHour>
 */
class CommercialDailyHourRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialDailyHour::class);
    }
}