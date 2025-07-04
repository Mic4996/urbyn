<?php

namespace App\Repository;

use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<User>
 */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /**
     * Verifica se o handle é único.
     *
     * @param string $handle O handle a ser verificado.
     * @return bool Retorna true se o handle for único, caso contrário, false.
     */
    public function isUniqueHandle(string $handle): bool
    {
        $qb = $this->createQueryBuilder('u')
            ->select('COUNT(u.id)')
            ->where('u.handle = :handle')
            ->setParameter('handle', $handle);

        return (int) $qb->getQuery()->getSingleScalarResult() === 0;
    }
}