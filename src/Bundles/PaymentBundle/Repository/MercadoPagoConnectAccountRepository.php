<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class MercadoPagoConnectAccountRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, MercadoPagoConnectAccount::class);
    }

    public function findOneByWorkspaceProfile(WorkspaceProfile $profile): ?MercadoPagoConnectAccount
    {
        return $this->findOneBy(['profile' => $profile]);
    }
}
