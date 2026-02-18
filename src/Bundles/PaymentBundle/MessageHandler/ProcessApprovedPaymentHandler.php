<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Message\ProcessApprovedPaymentMessage;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripePaymentService;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentService;
use App\Bundles\PaymentBundle\Event\PaymentApprovedEvent;
use App\Bundles\PaymentBundle\Event\PaymentFeeCollectionRequiredEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

#[AsMessageHandler]
final class ProcessApprovedPaymentHandler
{
    public function __construct(
        private readonly StripePaymentService $stripePaymentService,
        private readonly MercadoPagoPaymentService $mercadoPagoPaymentService,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(ProcessApprovedPaymentMessage $message): void
    {
        try {
            $this->logger->info('[ProcessApprovedPaymentHandler] Iniciando processamento de aprovação.', [
                'payment_id' => $message->getPaymentId()
            ]);

            // Envolvemos todo o processo crítico em uma transação
            $this->em->wrapInTransaction(function () use ($message) {
                
                // Sincroniza e Valida
                $payment = match($message->getGateway()) {
                    Gateway::STRIPE => $this->stripePaymentService->syncAndValidatePayment($message->getGatewayId()),
                    Gateway::MERCADOPAGO => $this->mercadoPagoPaymentService->syncAndValidatePayment($message->getPaymentId()),
                    default => null
                };

                if (!$payment) {
                    throw new \RuntimeException('[ProcessApprovedPaymentHandler] Falha ao sincronizar pagamento no processamento final.');
                }

                $this->em->persist($payment);

                // Lógica de Coleta de Taxas
                if ($payment->requiresFeeCollection()) {
                    // Verificamos se já não está coletado ou em processo
                    if ($payment->getFeeCollectionStatus() === PaymentFeeCollectionStatus::PENDING) {
                        
                        $this->logger->info('[ProcessApprovedPaymentHandler] Disparando coleta de taxas via Sincronização.', [
                            'payment_id' => $payment->getId()
                        ]);

                        $this->eventDispatcher->dispatch(new PaymentFeeCollectionRequiredEvent(
                            $payment->getGateway(),
                            $payment->getGatewayTransactionId(),
                            $payment->getId()
                        ));
                    }
                }

                // Dispara o evento DENTRO da transação
                // Isso garante que, se o Subscriber do evento falhar (ex: erro ao mudar status do pedido),
                // o pagamento NÃO será marcado como pago no banco (Rollback).
                $this->eventDispatcher->dispatch(new PaymentApprovedEvent(
                    $payment->getGateway(), 
                    $payment->getGatewayTransactionId(),
                    $payment->getId(),
                    $message->getPreviousStatus()
                ));
            });
            
            $this->logger->info('[ProcessApprovedPaymentHandler] Processamento concluído com sucesso.', [
                'payment_id' => $message->getPaymentId()
            ]);

        } catch (\Throwable $e) {
            $this->logger->critical('[ProcessApprovedPaymentHandler] Erro fatal no processamento assíncrono.', [
                'payment_id' => $message->getPaymentId(),
                'error' => $e->getMessage()
            ]);
            
            // Re-lança para que o Messenger possa tentar novamente (Retry Strategy)
            throw $e; 
        }
    }
}