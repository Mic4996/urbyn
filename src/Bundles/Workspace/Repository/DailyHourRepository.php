<?php

namespace App\Bundles\Workspace\Repository;

use App\Bundles\Workspace\Entity\DailyHour;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DailyHour>
 */
class DailyHourRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DailyHour::class);
    }
}