<?php

namespace App\Repository;

use App\Entity\User;
use App\Entity\UserFavorite;
use App\Enum\FavoriteTargetType;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<UserFavorite>
 */
class UserFavoriteRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, UserFavorite::class);
    }

    public function findFavoriteIdsForUser(User $user, FavoriteTargetType $type): array
    {
        $results = $this->createQueryBuilder('f')
            ->select('f.targetId')
            ->where('f.user = :user')
            ->andWhere('f.targetType = :type')
            ->setParameter('user', $user)
            ->setParameter('type', $type->value) // Usamos o value da Enum para a query
            ->getQuery()
            ->getScalarResult();

        return array_column($results, 'targetId');
    }

    public function isFavorite(User $user, FavoriteTargetType $type, string $id): bool
    {
        return (bool) $this->createQueryBuilder('f')
            ->select('COUNT(f.id)')
            ->where('f.user = :user')
            ->andWhere('f.targetType = :type')
            ->andWhere('f.targetId = :id')
            ->setParameter('user', $user)
            ->setParameter('type', $type->value)
            ->setParameter('id', $id)
            ->getQuery()
                ->getSingleScalarResult();
    }
}