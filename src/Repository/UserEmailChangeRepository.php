<?php

namespace App\Repository;

use App\Entity\UserEmailChange;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserEmailChange>
 */
class UserEmailChangeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserEmailChange::class);
    }

    /**
     * Retorna a troca de e-mail válida (ainda não expirada) para o e-mail informado.
     *
     * @param string $email
     * @return UserEmailChange|null
     */
    public function findValidByNewEmail(string $email): ?UserEmailChange
    {
        return $this->createQueryBuilder('ec')
            ->where('ec.newEmail = :email')
            ->andWhere('ec.expiresAt > :now')
            ->setParameter('email', $email)
            ->setParameter('now', new \DateTime())
            ->getQuery()
            ->getOneOrNullResult();
    }
}