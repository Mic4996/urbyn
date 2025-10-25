<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Event\PaymentStatusChangedEvent;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\StripeClient;
use Symfony\Component\Messenger\MessageBusInterface;

class PaymentService
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly PaymentRepository $paymentRepository,
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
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
            $order->setPayment($payment);
            $em->persist($order);
            $em->flush();
        });
    }

    /**
     * Obtém um pagamento pelo ID do gateway (ex: session_id do Stripe)
     */
    public function findByGatewayPaymentId(string $gatewayPaymentId): ?Payment
    {
        return $this->paymentRepository->findOneBy(['gatewayPaymentId' => $gatewayPaymentId]);
    }

    /**
     * Consulta o Stripe e retorna o status real do pagamento
     */
    public function fetchStripePaymentStatus(string $sessionId): ?string
    {
        try {
            $session = $this->stripeClient->checkout->sessions->retrieve($sessionId, []);
            return $session->payment_status ?? null;
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro ao consultar pagamento no Stripe', [
                'sessionId' => $sessionId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Verifica se um pagamento foi efetivamente pago no Stripe e atualiza o registro local.
     *
     * @return bool true se sincronizado com sucesso
     */
    public function syncStripePaymentStatus(Payment $payment): bool
    {
        if ($payment->getGatewayName() !== 'stripe' || !$payment->getGatewayPaymentId()) {
            return false;
        }

        $status = $this->fetchStripePaymentStatus($payment->getGatewayPaymentId());

        if (!$status) {
            return false;
        }

        $mapped = match ($status) {
            'paid' => 'paid',
            'unpaid', 'expired', 'canceled' => 'failed',
            default => 'pending',
        };

        if ($payment->getStatus()->value !== $mapped) {
            $status = PaymentStatus::tryFrom($mapped);
            if (!$status) {
                $this->logger->error('Status de pagamento do Stripe não mapeado para o enum local.', [
                    'payment_id' => $payment->getId(),
                    'gateway_id' => $payment->getGatewayPaymentId(),
                    'stripe_status' => $status,
                ]);
                return false;
            }
            $payment->setStatus($status);
            $this->em->flush();

            $this->logger->info('Status de pagamento sincronizado com Stripe', [
                'payment_id' => $payment->getId(),
                'gateway_id' => $payment->getGatewayPaymentId(),
                'status' => $mapped,
            ]);
        }

        return true;
    }

    /**
     * Antes de remover um pagamento, verifica se foi realmente pago no gateway.
     */
    public function safeDelete(Payment $payment): bool
    {
        if ($payment->isPaid()) {
            $this->logger->warning('[PaymentService::safeDelete] Tentativa de exclusão de pagamento já pago bloqueada.', [
                'payment_id' => $payment->getId(),
            ]);
            return false;
        }

        // Confere no gateway
        if ($payment->getGatewayPaymentId() && $payment->getGatewayName() === 'stripe') {
            $status = $this->fetchStripePaymentStatus($payment->getGatewayPaymentId());
            if ($status === 'paid') {
                $this->logger->warning('[PaymentService::safeDelete] Pagamento não pode ser removido: foi pago no Stripe.', [
                    'payment_id' => $payment->getId(),
                ]);
                return false;
            }
        }

        $this->em->remove($payment);
        $this->em->flush();
        return true;
    }

    /**
     * Atualiza o status do pagamento e persiste.
     */
    private function updateStatus(Payment $payment, PaymentStatus $status, PaymentContextType $paymentContextType, ?array $context = []): Payment
    {
        $previous = $payment->getStatus();

        if ($previous === $status) {
            return $payment; // evita escrita redundante
        }

        $payment->setStatus($status);
        $payment->setUpdatedAt(new \DateTime());

        $this->em->persist($payment);
        $this->em->flush();

        // Despacha evento assíncrono
        $this->bus->dispatch(new PaymentStatusChangedEvent(
            $payment->getId(),
            $paymentContextType,
            previousStatus: $payment->getStatus(),
            newStatus: PaymentStatus::PAID
        ));

        $this->logger->info('Status do pagamento atualizado e evento enfileirado', [
            'payment_id' => $payment->getId(),
            'from' => $previous?->value,
            'to' => $status->value,
            'context' => $context,
        ]);

        return $payment;
    }

    // ------------------------
    // Métodos helpers de estado
    // ------------------------

    public function markAsCreated(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::CREATED, $paymentContextType, $context);
    }

    public function markAsPending(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PENDING, $paymentContextType, $context);
    }

    public function markAsProcessing(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PROCESSING, $paymentContextType, $context);
    }

    public function markAsRequiresAction(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::REQUIRES_ACTION, $paymentContextType, $context);
    }

    public function markAsPaid(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::PAID, $paymentContextType, $context);
    }

    public function markAsFailed(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::FAILED, $paymentContextType, $context);
    }

    public function markAsCanceled(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::CANCELED, $paymentContextType, $context);
    }

    public function markAsRefunded(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::REFUNDED, $paymentContextType, $context);
    }

    public function markAsNoPaymentRequired(Payment $payment, PaymentContextType $paymentContextType, array $context = []): Payment
    {
        return $this->updateStatus($payment, PaymentStatus::NO_PAYMENT_REQUIRED, $paymentContextType, $context);
    }
}
