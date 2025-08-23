<?php

namespace App\Bundles\PluginStoreBundle\Repository;

use App\Bundles\PluginStoreBundle\Entity\PluginInstallation;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<PluginInstallation>
 */
class PluginInstallationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, PluginInstallation::class);
    }
}