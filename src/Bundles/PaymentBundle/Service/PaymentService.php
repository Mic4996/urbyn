<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Contract\GatewaySyncInterface;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Message\ExecuteRefundMessage;
use App\Enum\ActionSource;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\Messenger\MessageBusInterface;

class PaymentService
{
     /**
     * @param iterable<GatewaySyncInterface> $syncers
     */
    public function __construct(
        #[AutowireIterator(tag:'app.payment_gateway_syncer')]
        private readonly iterable $syncers,
        private readonly MessageBusInterface $bus,
        private readonly PaymentSyncService $paymentSyncService,
        private readonly LoggerInterface $logger
    ) {
    }

    /**
     * Ponto de entrada para estornos iniciados pelo sistema (ex: cancelamento de pedido)
     */
    public function requestRefund(Payment $payment, ActionSource $source, string $reason, ?int $amount = null): void
    {
        if (!$payment->isPaid()) {
            $this->logger->warning('[PaymentService] Tentativa de estorno em pagamento não aprovado.', [
                'payment_id' => $payment->getId(),
                'status' => $payment->getStatus()->value
            ]);
            return;
        }

        // Despachamos para a fila (async)
        // O valor (amount) passamos como null para que o Refunder 
        // decida entre Total ou Líquido baseado na ActionSource.
        $this->bus->dispatch(new ExecuteRefundMessage(
            $payment->getId(),
            $source,
            $reason,
            $amount
        ));

        $this->logger->info('[PaymentService] Solicitação de estorno enviada para a fila.', [
            'payment_id' => $payment->getId(),
            'source' => $source->value
        ]);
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
                    try {
                        $this->paymentSyncService->sync($payment);
                    } catch (\Throwable $e) {
                        $this->logger->error('[PaymentService] Falha ao atualizar status após sincronização.', [
                            'payment_id' => $payment->getId(),
                            'error' => $e->getMessage()
                        ]);
                        return $payment->getStatus();
                    }
                    return $newStatus;
                }
                break;
            }
        }

        return $payment->getStatus();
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
