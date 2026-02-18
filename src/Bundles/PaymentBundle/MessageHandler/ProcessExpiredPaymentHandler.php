<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentExpiredEvent;
use App\Bundles\PaymentBundle\Message\ProcessExpiredPaymentMessage;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Psr\Log\LoggerInterface;

#[AsMessageHandler]
final class ProcessExpiredPaymentHandler
{
    public function __construct(
        private readonly PaymentRepository $paymentRepository,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function __invoke(ProcessExpiredPaymentMessage $message): void
    {
        try {

            $this->logger->info('[ProcessExpiredPaymentHandler] Iniciando processamento de expiração.', [
                'payment_id' => $message->getPaymentId()
            ]);

            $this->em->wrapInTransaction(function () use ($message) {

                /**
                 * @var Payment|null $payment
                 */
                $payment = $this->paymentRepository->find($message->getPaymentId());

                if (!$payment) {
                    throw new \RuntimeException('[ProcessExpiredPaymentHandler] Pagamento não encontrado.');
                }

                if ($payment->getStatus()->isFinal()) {
                    $this->logger->warning('[ProcessExpiredPaymentHandler] Ignorando expiração: pagamento já está em estado final.', [
                        'payment_id' => $payment->getId(),
                        'current_status' => $payment->getStatus()->value
                    ]);
                    return;
                }

                $payment->setStatus(PaymentStatus::EXPIRED);
                $this->em->persist($payment);

                $this->eventDispatcher->dispatch(new PaymentExpiredEvent(
                    $payment->getGateway(), 
                    $payment->getGatewaySessionId(),
                    $payment->getId()
                ));
            });
            
            $this->logger->info('[ProcessExpiredPaymentHandler] Processamento concluído com sucesso.', [
                'payment_id' => $message->getPaymentId()
            ]);

        } catch (\Throwable $e) {
            $this->logger->critical('[ProcessExpiredPaymentHandler] Erro fatal no processamento assíncrono.', [
                'payment_id' => $message->getPaymentId(),
                'error' => $e->getMessage()
            ]);
            throw $e; // Re-throw para que o Messenger possa tratar a falha (ex: retry, dead letter)
        }
    }
}