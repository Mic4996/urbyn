<?php

namespace App\Bundles\Workspace\Repository;

use App\Bundles\Workspace\Entity\WeekdayHour;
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