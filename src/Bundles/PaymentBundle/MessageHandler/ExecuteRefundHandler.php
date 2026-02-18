<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Event\PaymentRefundedEvent;
use App\Bundles\PaymentBundle\Message\ExecuteRefundMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Refund\Registry\PaymentRefundRegistry;
use App\Enum\ActionSource;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

#[AsMessageHandler]
final class ExecuteRefundHandler
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly PaymentRefundRegistry $refundRegistry,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(ExecuteRefundMessage $message): void
    {
        try {
            $this->logger->info("[ExecuteRefundHandler] Iniciando processamento de estorno.", [
                'payment_id' => $message->getPaymentId()
            ]);

            $this->em->wrapInTransaction(function () use ($message) {
                /** @var Payment|null $payment */
                $payment = $this->paymentRepository->find($message->getPaymentId());

                // O pagamento precisa existir e estar num estado "estornável"
                if (!$payment || !$payment->isPaid()) {
                    $this->logger->warning("[ExecuteRefundHandler] Abortando: Pagamento não encontrado ou não está pago.", [
                        'payment_id' => $message->getPaymentId()
                    ]);
                    return;
                }

                // Se houver um reembolso em processamento há menos de 5 minutos, 
                // podemos ignorar para evitar duplicidade rápida (race condition)
                $latest = $payment->getLatestRefund();
                if ($latest && $latest->getStatus() === RefundStatus::PROCESSING && $latest->getUpdatedAt() > new \DateTime('-5 minutes')) {
                    return;
                }

                // Localiza o refunder (Stripe/MP)
                $refunder = $this->refundRegistry->getRefunder($payment->getGateway());

                // Executa a chamada externa à API do Gateway
                $source = $message->getSource();
                $amount = $message->getAmount() !== null && $message->getAmount() > 0 
                    ? $message->getAmount() 
                    : (($source === ActionSource::SELLER) 
                ? $payment->getAmount() 
                : $payment->getNetAmount());

                $success = $refunder->refund(
                    $payment, $source, $amount, 
                    $message->getReason() ?? 'Cancelamento solicitado.'
                );

                if ($success) {
                    $payment->setStatus(PaymentStatus::REFUNDED);
                } else {
                    $payment->setStatus(PaymentStatus::REFUND_PENDING);
                }

                $this->em->persist($payment);

                // Dispara o evento de estorno APENAS se a operação foi bem-sucedida
                $this->eventDispatcher->dispatch(new PaymentRefundedEvent(
                    $payment->getGateway(),
                    $payment->getGatewayTransactionId(),
                    $amount,
                    $payment->getId()
                ));

                $this->logger->info("[ExecuteRefundHandler] Estorno processado com sucesso.", [
                    'payment_id' => $payment->getId()
                ]);
            });

        } catch (\Throwable $e) {
            $this->logger->error("[ExecuteRefundHandler] Erro CRÍTICO no estorno assíncrono.", [
                'payment_id' => $message->getPaymentId(),
                'error' => $e->getMessage()
            ]);
            
            // Re-lançamos para o Messenger tentar novamente (Retry Strategy)
            throw $e; 
        }
    }
}