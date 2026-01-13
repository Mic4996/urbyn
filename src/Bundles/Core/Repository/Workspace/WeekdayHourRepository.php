<?php

namespace App\Bundles\Core\Repository\Workspace;

use App\Bundles\Core\Entity\Workspace\WeekdayHour;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WeekdayHour>
 */
class WeekdayHourRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WeekdayHour::class);
    }
}