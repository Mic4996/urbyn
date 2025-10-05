<?php

namespace App\Bundles\Workspace\CommercialBundle\Repository;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialSettings>
 */
class CommercialSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialSettings::class);
    }
}
