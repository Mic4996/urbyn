<?php

namespace App\Bundles\Workspace\CommercialBundle\Repository;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialWeekdayHour;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialWeekdayHour>
 */
class CommercialWeekdayHourRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialWeekdayHour::class);
    }
}