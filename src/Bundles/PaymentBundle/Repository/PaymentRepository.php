<?php

namespace App\Bundles\PaymentBundle\Repository;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Util\StripeIdHelper;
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
     * @return Payment[]
     */
    public function findByContext(PaymentContextType $type, string $id): array
    {
        return $this->findBy(
            [
                'contextType' => $type,
                'contextId' => $id
            ],
            ['createdAt' => 'DESC']
        );
    }

    public function findLatestByContext(PaymentContextType $type, string $id): ?Payment
    {
        return $this->findOneBy(
            ['contextType' => $type, 'contextId' => $id],
            ['createdAt' => 'DESC']
        );
    }

    public function countByContextAndStatus(PaymentContextType $type, string $id, PaymentStatus $status): int
    {
        return (int) $this->createQueryBuilder('p')
            ->select('count(p.id)')
            ->where('p.contextType = :type')
            ->andWhere('p.contextId = :id')
            ->andWhere('p.status = :status')
            ->setParameter('type', $type)
            ->setParameter('id', $id)
            ->setParameter('status', $status)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Busca pagamentos que estão PENDING há mais de X minutos
     */
    public function findStalePendingPayments(int $minutes = 15): array
    {
        $limitDate = new \DateTimeImmutable("-{$minutes} minutes");

        return $this->createQueryBuilder('p')
            ->where('p.status = :status')
            ->andWhere('p.createdAt <= :limit')
            ->setParameter('status', PaymentStatus::PENDING)
            ->setParameter('limit', $limitDate)
            ->getQuery()
            ->getResult();
    }

    /**
     * Busca um pagamento pelo ID do Gateway, identificando automaticamente o campo correto.
     */
    public function findByStripeId(string $stripeId): ?Payment
    {
        if (!$stripeId) {
            return null;
        }
        
        // Usando a lógica que centralizamos
        $field = match (true) {
            StripeIdHelper::isSession($stripeId) => 'gatewaySessionId',
            StripeIdHelper::isIntent($stripeId) => 'gatewayTransactionId',
            default => null
        };

        if (!$field) {
            return null;
        }

        return $this->findOneBy([$field => $stripeId, 'gateway' => Gateway::STRIPE->value]);
    }

    /**
     * Busca um pagamento pelo ID do Gateway, considerando múltiplos campos possíveis.
     * @param string $id podendo ser gatewayTransactionId, gatewaySessionId ou id primario.
     */
    public function findOneByGatewayId(string $id, Gateway $gateway): ?Payment
    {
        return $this->createQueryBuilder('p')
            ->where('p.gateway = :gateway')
            ->andWhere('p.gatewayTransactionId = :id OR p.gatewaySessionId = :id OR p.id = :id')
            ->setParameter('gateway', $gateway->value)
            ->setParameter('id', $id)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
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
            ->andWhere('p.gateway = :gateway')
            ->andWhere('p.status = :paid')
            ->setParameters(new ArrayCollection([
                'gateway' => $gatewayName,
                'paid' => PaymentStatus::PAID,
            ]))
            ->getQuery()
            ->getSingleScalarResult();
    }
}
