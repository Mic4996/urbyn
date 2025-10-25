<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Payment>
 */
class PaymentRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Payment::class);
    }

    /**
     * Busca pagamentos por status.
     *
     * @return Payment[]
     */
    public function findByStatus(PaymentStatus $status): array
    {
        return $this->createQueryBuilder('p')
            ->andWhere('p.status = :status')
            ->setParameter('status', $status)
            ->orderBy('p.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Retorna o total pago (somatório) no gateway informado.
     */
    public function getTotalPaidByGateway(string $gatewayName): float
    {
        return (float) $this->createQueryBuilder('p')
            ->select('COALESCE(SUM(p.amount), 0)')
            ->andWhere('p.gatewayName = :gateway')
            ->andWhere('p.status = :paid')
            ->setParameters(new ArrayCollection([
                'gateway' => $gatewayName,
                'paid' => PaymentStatus::PAID,
            ]))
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Salva um pagamento (persist + flush opcional).
     */
    public function save(Payment $payment, bool $flush = true): void
    {
        $this->_em->persist($payment);
        if ($flush) {
            $this->_em->flush();
        }
    }

    /**
     * Remove um pagamento (soft delete poderia ser implementado depois).
     */
    public function remove(Payment $payment, bool $flush = true): void
    {
        $this->_em->remove($payment);
        if ($flush) {
            $this->_em->flush();
        }
    }
}
