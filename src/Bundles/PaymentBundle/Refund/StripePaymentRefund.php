<?php

namespace App\Bundles\PaymentBundle\Refund;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\PaymentRefund;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Refund\Registry\PaymentRefundInterface;
use App\Enum\ActionSource;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.payment_refunder')]
class StripePaymentRefund implements PaymentRefundInterface
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(Gateway $gateway): bool
    {
        return $gateway === Gateway::STRIPE;
    }

    public function refund(Payment $payment, ActionSource $source, int $amount, string $reason): bool 
    {
        if (!$payment->isPaid()) {
            $this->logger->error("[StripePaymentRefund] Tentativa de estorno em pagamento não aprovado ID: {$payment->getId()}");
            return false;
        }

        $latestRefund = $payment->getLatestRefund();
        
        // Se já está completo, retornamos true para o Handler saber que o objetivo foi atingido
        if ($latestRefund && $latestRefund->getStatus() === RefundStatus::COMPLETED) {
            $this->logger->info("[StripePaymentRefund] Pagamento ID: {$payment->getId()} já foi estornado anteriormente.");
            return true; 
        }

        if (!$latestRefund || $latestRefund->getStatus() === RefundStatus::FAILED_CRITICAL) {
            // Lógica de cálculo conforme a origem do cancelamento (Seller vs Customer)
            $refundAmount = $amount > 0 ? $amount : (($source === ActionSource::SELLER) 
                ? $payment->getAmount() 
                : $payment->getNetAmount());

            $latestRefund = new PaymentRefund($payment, $refundAmount);
            $this->em->persist($latestRefund);
            $this->em->flush(); // Precisamos do ID para o metadado do Stripe
        }

        return $this->executeRefund($latestRefund, $reason);
    }

    private function executeRefund(PaymentRefund $refund, string $reason): bool
    {
        $payment = $refund->getPayment();
        $refund->setStatus(RefundStatus::PROCESSING);
        $refund->incrementAttempts();

        try {
            $stripe = $this->stripeClientFactory->create();

            $params = [
                'payment_intent' => $payment->getGatewayTransactionId(),
                'amount' => (int) $refund->getAmount(), 
                'reason' => 'requested_by_customer',
                'refund_application_fee' => false, 
                'reverse_transfer' => true,        
                'metadata' => [
                    'urbyn_refund_id' => $refund->getId(),
                    'reason_text' => $reason
                ]
            ];

            $stripeResponse = $stripe->refunds->create($params);

            // Atualizamos apenas a entidade de Refund
            $refund->setGatewayRefundId($stripeResponse->id);
            $refund->setStatus(RefundStatus::COMPLETED);
            $this->em->persist($refund);

            return true;

        } catch (ApiErrorException $exception) {
            $message = $exception->getMessage();
            $refund->addErrorLog($message);
            
            $shouldRetry = false;
            $isCritical = true;

            if ($exception->getStripeCode() === 'balance_insufficient') {
                $shouldRetry = true;
                $isCritical = false;
            }

            if ($shouldRetry) {
                $refund->setStatus(RefundStatus::RETRY_SCHEDULED);
                $refund->setNextAttemptAt(new \DateTimeImmutable('+24 hours'));
            } elseif ($isCritical) {
                $refund->setStatus(RefundStatus::FAILED_CRITICAL);
            }

            $this->em->persist($refund);

            return false;
        }
    }
}