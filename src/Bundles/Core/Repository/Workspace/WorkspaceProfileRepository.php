<?php

namespace App\Bundles\Core\Repository\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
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