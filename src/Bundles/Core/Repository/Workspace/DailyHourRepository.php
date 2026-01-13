<?php

namespace App\Bundles\Core\Repository\Workspace;

use App\Bundles\Core\Entity\Workspace\DailyHour;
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