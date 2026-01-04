<?php

namespace App\Bundles\PaymentBundle\EventListener;

use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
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
    }
}