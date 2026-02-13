<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Contract\GatewaySyncInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Event\PaymentFeeCollectionRequiredEvent;
use App\Bundles\PaymentBundle\Event\PaymentRefundedEvent;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class PaymentService
{
     /**
     * @param iterable<GatewaySyncInterface> $syncers
     */
    public function __construct(
        #[AutowireIterator(tag:'app.payment_gateway_syncer')]
        private readonly iterable $syncers,
        private readonly EntityManagerInterface $em,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Método unificado para sincronizar qualquer gateway.
     */
    public function syncWithGateway(Payment $payment): PaymentStatus
    {
        if ($payment->getStatus()->isFinal()) {
            return $payment->getStatus();
        }

        foreach ($this->syncers as $syncer) {
            if ($syncer->supports($payment->getGateway())) {
                $newStatus = $syncer->getRemoteStatus($payment);
                
                if ($newStatus && $newStatus !== $payment->getStatus()) {
                    $this->updateStatus($payment, $newStatus, $payment->getContextType());
                    return $newStatus;
                }
                break;
            }
        }

        return $payment->getStatus();
    }

    /**
     * Atualiza o status do pagamento com atomicidade e dispara eventos específicos.
     */
    private function updateStatus(Payment $payment, PaymentStatus $newStatus, PaymentContextType $contextType): Payment
    {
        $oldStatus = $payment->getStatus();

        if ($oldStatus === $newStatus) {
            return $payment;
        }

        try {
            // Garante que a persistência e o disparo do evento ocorram na mesma transação
            $this->em->wrapInTransaction(function() use ($payment, $newStatus, $oldStatus, $contextType) {
                
                $payment->setStatus($newStatus);
                $payment->setUpdatedAt(new \DateTime());

                // Lógica de Coleta de Taxas (Safety Net para Sincronização Manual)
                if ($newStatus->isPaid() && $payment->requiresFeeCollection()) {
                    // Verificamos se já não está coletado ou em processo
                    if ($payment->getFeeCollectionStatus() === PaymentFeeCollectionStatus::PENDING) {
                        
                        $this->logger->info('[PaymentService] Disparando coleta de taxas via Sincronização.', [
                            'payment_id' => $payment->getId()
                        ]);

                        $this->eventDispatcher->dispatch(new PaymentFeeCollectionRequiredEvent(
                            $payment->getGateway(),
                            $payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId(),
                            $payment->getContextType(),
                            $oldStatus,
                            $newStatus,
                            $payment->getId()
                        ));
                    }
                }

                // Criamos o evento específico com base no novo status
                $event = $this->createStatusSpecificEvent($payment, $oldStatus, $newStatus, $contextType);

                // Despachamos o evento
                if ($event) {
                    $this->eventDispatcher->dispatch($event);
                }
            });

            $this->logger->info('[PaymentService] Status atualizado com sucesso.', [
                'payment_id' => $payment->getId(),
                'old' => $oldStatus->value,
                'new' => $newStatus->value
            ]);

        } catch (\Throwable $e) {
            $this->logger->error('[PaymentService] Falha crítica ao atualizar status do pagamento.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);
            throw $e;
        }

        return $payment;
    }

    /**
     * Helper para instanciar o evento correto conforme o status
     */
    private function createStatusSpecificEvent(Payment $payment, PaymentStatus $old, PaymentStatus $new, PaymentContextType $type): ?object
    {
        // Mapeamos o Gateway através do Enum para o Evento
        $gateway = $payment->getGateway();
        $gatewayId = $payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId();

        return match(true) {
            $new->isPaid() => new PaymentApprovedEvent($gateway, $gatewayId, $type, $old, $new, $payment->getId()),
            $new->isExpired() => new PaymentExpiredEvent($gateway, $gatewayId, $type, $old, $new, $payment->getId()),
            $new->isFailed(), $new->isCanceled() => new PaymentCanceledEvent($gateway, $gatewayId, $type, $old, $new, $payment->getId()),
            $new->isRefunded() => new PaymentRefundedEvent($gateway, $gatewayId, $type, $old, $new, $payment->getId(), ActionSource::PAYMENT_GATEWAY, 'Processo de reembolso automatizado'),
            default => null
        };
    }

    /**
     * Adiciona um pagamento a um pedido.
     *
     * @param AbstractOrder $order O pedido ao qual o pagamento será adicionado.
     * @param Payment $payment O pagamento a ser adicionado.
     */
    public function addPaymentToOrder(AbstractOrder $order, Payment $payment): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $payment) {
            $order->addPayment($payment);
            $em->flush();
        });
    }


    /**
     * Verifica se é possível alterar o método de pagamento do pagamento fornecido.
     *
     * @param Payment|null $payment O pagamento a ser verificado.
     * @return bool Retorna true se o método de pagamento puder ser alterado, false caso contrário.
     */
    public function canChangePaymentMethod(?Payment $payment = null): bool
    {
        if (!$payment) {
            // Nenhum pagamento iniciado, livre para escolher
            return true;
        }

        if ($payment->isExpired()) {
            return true; 
        }

        // Se o status local já é final (PAID, CANCELED, etc), 
        // permitimos trocar para gerar um NOVO pagamento se necessário.
        if ($payment->getStatus()->isFinal()) {
            return true;
        }

        // Tenta sincronizar com o gateway para garantir que não foi pago nos últimos segundos
        $realStatus = $this->syncWithGateway($payment);

        /**
         * Bloqueamos a troca se o pagamento estiver em um estado "ativo" ou "concluído".
         * Se estiver PAID: bloqueado (já recebeu).
         * Se estiver PROCESSING ou PENDING: bloqueado (evita duplicidade enquanto o gateway processa).
         * Se estiver REQUIRES_ACTION: bloqueado (o usuário iniciou um 3D Secure ou Pix e deve terminar).
         */
        $blockedStatuses = [
            PaymentStatus::PAID,
            PaymentStatus::PROCESSING,
            PaymentStatus::PENDING,
            PaymentStatus::REQUIRES_ACTION,
        ];

        $isBlocked = in_array($realStatus, $blockedStatuses, true);

        if ($isBlocked) {
            $this->logger->info('[PaymentService] Troca de método bloqueada pelo status atual.', [
                'payment_id' => $payment->getId(),
                'status' => $realStatus->value
            ]);
        }

        return !$isBlocked;
    }

    /**
     * Consulta a validade de um pagamento
     * o pagamento tambem e considerado valido caso esteja em processamento, pendente ou ainda aguardando ação do pagador
     */
    public function isValidPayment(?Payment $payment = null): bool 
    {
        if (!$payment) {
            return false;
        }

        if ($payment->getStatus()->isPaid()) {
            return true;
        }

        // Tenta sincronizar com o gateway para garantir que não foi pago nos últimos segundos
        $realStatus = $this->syncWithGateway($payment);
        if ($realStatus->isFinal() && !$realStatus->isPaid()) {
            return false;
        }

        $validStatuses = [
            PaymentStatus::PROCESSING,
            PaymentStatus::PENDING,
            PaymentStatus::REQUIRES_ACTION,
        ];

        return in_array($realStatus, $validStatuses, true);
    }
}
