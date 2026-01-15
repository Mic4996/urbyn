<?php

namespace App\Bundles\PaymentBundle\EventListener;

use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Service\Webhook\Processor\OrderPaymentProcessor;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener(event: PaymentStatusChangedEvent::class, method: 'onPaymentStatusChanged')]
class PaymentStatusListener
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly OrderPaymentProcessor $orderProcessor
    ) {}

    public function onPaymentStatusChanged(PaymentStatusChangedEvent $event): void
    {
        $this->logger->info("[PaymentStatusListener] Status alterado para {$event->newStatus->value}", [
            'payment_id' => $event->paymentId,
            'context' => $event->contextType->value
        ]);

        match ($event->contextType) {
            PaymentContextType::ORDER => $this->orderProcessor->process($event),
            default => $this->logger->warning("Contexto sem processador: " . $event->contextType->value),
        };
    }

/*     public function onPaymentStatusChanged(PaymentStatusChangedEvent $event): void
    {
        if (!in_array($event->newStatus, [PaymentStatus::PAID, PaymentStatus::EXPIRED, PaymentStatus::FAILED])) {
            return;
        }

        $this->logger->info("[PaymentStatusListener] Processando pagamento aprovado", [
            'payment_id' => $event->paymentId,
            'context' => $event->contextType->value
        ]);

        // Processamento por Contexto
        match ($event->contextType) {
            PaymentContextType::ORDER => $this->orderProcessor->process($event),
            default => $this->logger->warning("Contexto de pagamento sem processador definido: " . $event->contextType->value),
        };
    } */
}