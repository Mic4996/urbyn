<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Message\ProcessCanceledPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Event\PaymentCanceledEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

#[AsMessageHandler]
final class ProcessCanceledPaymentHandler
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(ProcessCanceledPaymentMessage $message): void
    {
        try {
            $this->logger->info('[ProcessCanceledPaymentHandler] Iniciando processamento de cancelamento.', [
                'payment_id' => $message->getPaymentId()
            ]);

            $this->em->wrapInTransaction(function () use ($message) {
                /** @var Payment|null $payment */
                $payment = $this->paymentRepository->find($message->getPaymentId());

                if (!$payment) {
                    throw new \RuntimeException('[ProcessCanceledPaymentHandler] Pagamento não encontrado localmente.');
                }

                // Se o pagamento já atingiu um estado final (PAID, REFUNDED), 
                // não permitimos que um evento de cancelamento tardio sobrescreva a verdade.
                if ($payment->getStatus()->isFinal()) {
                    $this->logger->warning('[ProcessCanceledPaymentHandler] Ignorando cancelamento: pagamento já está em estado final.', [
                        'payment_id' => $payment->getId(),
                        'current_status' => $payment->getStatus()->value
                    ]);
                    return;
                }

                $payment->setStatus(PaymentStatus::CANCELED);
                $this->em->persist($payment);

                // O OrderBundle ouvirá este evento para decidir se cancela o pedido ou 
                // permite que o cliente tente outro método de pagamento.
                $this->eventDispatcher->dispatch(new PaymentCanceledEvent(
                    $payment->getGateway(), 
                    $payment->getGatewayTransactionId() ?? $payment->getGatewaySessionId(),
                    $payment->getId()
                ));
            });

            $this->logger->info('[ProcessCanceledPaymentHandler] Processamento concluído com sucesso.', [
                'payment_id' => $message->getPaymentId()
            ]);

        } catch (\Throwable $e) {
            $this->logger->critical('[ProcessCanceledPaymentHandler] Erro fatal no processamento assíncrono.', [
                'payment_id' => $message->getPaymentId(),
                'error' => $e->getMessage()
            ]);
            
            throw $e; // Permite o retry do Messenger
        }
    }
}