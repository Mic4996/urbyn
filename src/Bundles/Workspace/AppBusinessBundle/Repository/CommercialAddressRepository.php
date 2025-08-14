<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Repository;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAddress;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<CommercialAddress>
 */
class CommercialAddressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, CommercialAddress::class);
    }

    /**
     * Obtém um endereço pelo id e perfil.
     * @param int $id O id do endereço.
     * @param CommercialAccount $profile O perfil associado ao endereço.
     * @return CommercialAddress|null O endereço ou null caso não exista.
     */
    public function getAddressByIdAndProfile(int $id, CommercialAccount $profile): ?CommercialAddress
    {
        return $this->createQueryBuilder('a')
            ->where('a.id = :id')
            ->andWhere('a.profile = :profile')
            ->setParameter('id', $id)
            ->setParameter('profile', $profile)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Obtém o endereço principal de um perfil.
     * @param CommercialAccount $profile O perfil.
     * @return CommercialAddress|null O endereço principal ou null caso não exista.
     */
    public function getMainAddressByProfile(CommercialAccount $profile): ?CommercialAddress
    {
        return $this->createQueryBuilder('a')
            ->where('a.profile = :profile')
            ->andWhere('a.isMainAddress = true')
            ->setParameter('profile', $profile)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
