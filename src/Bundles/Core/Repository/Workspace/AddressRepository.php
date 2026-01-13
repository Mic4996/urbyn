<?php

namespace App\Bundles\Core\Repository\Workspace;

use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Core\Entity\Workspace\Address;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Address>
 */
class AddressRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Address::class);
    }

    /**
     * Obtém um endereço pelo id e perfil.
     * @param int $id O id do endereço.
     * @param CommercialAccount $profile O perfil associado ao endereço.
     * @return Address|null O endereço ou null caso não exista.
     */
    public function getAddressByIdAndProfile(int $id, CommercialAccount $profile): ?Address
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
     * @return Address|null O endereço principal ou null caso não exista.
     */
    public function getMainAddressByProfile(CommercialAccount $profile): ?Address
    {
        return $this->createQueryBuilder('a')
            ->where('a.profile = :profile')
            ->andWhere('a.isMainAddress = true')
            ->setParameter('profile', $profile)
            ->getQuery()
            ->getOneOrNullResult();
    }
}
