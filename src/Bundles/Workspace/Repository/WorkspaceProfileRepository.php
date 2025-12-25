<?php

namespace App\Bundles\Workspace\Repository;

use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<WorkspaceProfile>
 */
class WorkspaceProfileRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, WorkspaceProfile::class);
    }
}