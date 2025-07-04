<?php

namespace App\Repository;

use App\Entity\UserAuthenticationMethod;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserAuthenticationMethod>
 */
class UserAuthenticationMethodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserAuthenticationMethod::class);
    }
}