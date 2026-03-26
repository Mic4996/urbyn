<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Config\StripeGatewayConfig;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class StripeCheckoutService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        //private readonly StripePayerMapper $payerMapper,
        private readonly StripeGatewayConfig $stripeConfig,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $checkoutLogger
    ) {}

    public function createCheckoutSession(
        StripeConnectAccount $connectAccount,
        Payment $payment,
        Payer $payer,
        PaymentMethod $paymentMethod,
        array $lineItems,
        int $totalDiscount,
        \DateTimeInterface $expiresAt,
        string $successUrl,
        string $cancelUrl,
        string $idempotencyPrefix
    ): Payment {

        $stripeClient = $this->stripeClientFactory->create();
        $stripeCouponId = null;

        // Criação do Cupom Ad-hoc (se houver desconto)
        if ($totalDiscount > 0) {
            try {
                $coupon = $stripeClient->coupons->create([
                    'amount_off' => $totalDiscount,
                    'currency' => 'brl',
                    'duration' => 'once',
                    'name' => "Desc. Pagamento #{$payment->getId()}",
                ]);
                $stripeCouponId = $coupon->id;
                $payment->setGatewayCouponId($stripeCouponId);
            } catch (\Exception $e) {
                $this->checkoutLogger->error('[Stripe] Falha ao criar cupom', ['error' => $e->getMessage()]);
                throw new \Exception("Erro ao processar desconto no gateway.");
            }
        }

        try {
            // Parâmetros da Sessão
            $sessionParams = [
                'mode' => 'payment',
                'client_reference_id' => (string) $payment->getId(),
                'line_items' => $lineItems,
                'customer_email' => $payer->getEmail(),
                'payment_method_types' => $this->mapPaymentMethod($paymentMethod),
                // Se for Boleto, o Stripe exige configurações adicionais de expiração:
                'payment_method_options' => [
                    'boleto' => [
                        'expires_after_days' => 3,
                    ],
                    'pix' => [
                        'expires_after_seconds' => 1800, // 30 minutos
                    ],
                ],
                'payment_intent_data' => array_filter([
                    'application_fee_amount' => $payment->getPlatformFee(),
                    'description' => $payment->getDescription(),
                    'metadata' => [
                        'local_payment_id' => (string) $payment->getId(),
                    ],
                    'transfer_data' => [
                        'destination' => $connectAccount->getAccountId(),
                    ],
                    'receipt_email' => $this->stripeConfig->isSendReceiptsEnabled() ? $payer->getEmail() : null,
                ]),
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
                'expires_at' => $expiresAt->getTimestamp(),
            ];

            if ($stripeCouponId) {
                $sessionParams['discounts'] = [['coupon' => $stripeCouponId]];
            }

            // Criação da Sessão com Chave de Idempotência
            $session = $stripeClient->checkout->sessions->create($sessionParams, [
                'idempotency_key' => $idempotencyPrefix . '_pay_' . $payment->getId(),
            ]);

            // Atualização do registro local
            $payment
                ->setGatewaySessionId($session->id)
                ->setCheckoutUrl($session->url)
                ->setExpiresAt($expiresAt)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->persist($payment);
            $this->em->flush();

            return $payment;

        } catch (\Exception $e) {
            $this->checkoutLogger->error('[Stripe] Falha ao criar sessão de checkout.', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage()
            ]);

            // Clean up: Remove o pagamento local se a sessão falhar na origem
            $this->em->remove($payment);
            $this->em->flush();

            throw new \Exception("Não foi possível gerar a sessão de pagamento no Stripe.");
        }
    }

    private function mapPaymentMethod(PaymentMethod $method): array
    {
        return match (true) {
            $method->isCreditCard() => ['card'],
            $method->isPix()        => ['pix'],
            $method->isTicket()     => ['boleto'],
            default                 => ['card'], // Fallback seguro
        };
    }
}