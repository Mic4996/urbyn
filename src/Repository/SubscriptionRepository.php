<?php

namespace App\Repository;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SubscriptionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Subscription::class);
    }

    /**
     * Busca assinaturas ativas que vencem dentro de um intervalo específico.
     * Útil para processar cobranças de plugins antes do fechamento da fatura no Stripe.
     *
     * @param \DateTimeInterface $start
     * @param \DateTimeInterface $end
     * @return Subscription[]
     */
    public function findExpiringBetween(\DateTimeInterface $start, \DateTimeInterface $end): array
    {
        return $this->createQueryBuilder('s')
            ->andWhere('s.status = :status')
            ->andWhere('s.currentPeriodEnd >= :start')
            ->andWhere('s.currentPeriodEnd <= :end')
            ->setParameter('status', SubscriptionStatus::ACTIVE)
            ->setParameter('start', $start)
            ->setParameter('end', $end)
            ->getQuery()
            ->getResult();
    }
}
