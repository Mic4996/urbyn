<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class StripeConnectAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, StripeConnectAccount::class);
    }

    public function findOneByWorkspaceProfile(WorkspaceProfile $profile): ?StripeConnectAccount
    {
        return $this->findOneBy(['profile' => $profile]);
    }
}
