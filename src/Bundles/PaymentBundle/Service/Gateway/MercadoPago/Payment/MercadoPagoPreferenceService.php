<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPayerMapper;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentMethodsResolver;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Preference\PreferenceClient;
use MercadoPago\Client\Common\RequestOptions;
use Psr\Log\LoggerInterface;

class MercadoPagoPreferenceService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MercadoPagoGatewayConfig $mpConfig,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly MercadoPagoPayerMapper $payerMapper,
        private readonly MercadoPagoPaymentMethodsResolver $methodResolver,
        private readonly LoggerInterface $checkoutLogger
    ) {}

    public function createCardPreference(
        MercadoPagoConnectAccount $mpAccount, 
        Payment $payment, 
        Payer $payer, 
        \DateTime $expiresAt, 
        array $items, 
        string $successUrl, 
        string $cancelUrl, 
        string $pendingUrl, 
        string $idempotencyKey
    ): Payment
    {
        try {
            $client = new PreferenceClient();
            
            $platformFee = $payment->getPlatformFee() > 0 ? (float) ($payment->getPlatformFee() / 100) : null;

            $requestOptions = new RequestOptions($mpAccount->getAccessToken());
            $requestOptions->setCustomHeaders([
                "X-Idempotency-Key: {$idempotencyKey}"
            ]);

            $payerData = $this->payerMapper->map($payer);

            // Criar Preferência no MP
            $preference = $client->create([
                "external_reference" => (string) $payment->getId(),
                "items" => $items,
                "payer" => $payerData,
                "marketplace_fee" => $platformFee,
                "payment_methods" => $this->methodResolver->resolve(),
                "back_urls" => [
                    "success" => $successUrl,
                    "failure" => $cancelUrl,
                    "pending" => $pendingUrl,
                ],
                "notification_url" => $this->mpConfig->getWebhookUrl(),
                "statement_descriptor" => mb_strimwidth(strtoupper($this->globalConfig->getMarketplaceName()), 0, 22),
                "expires" => true,
                "expiration_date_to" => $expiresAt->format('Y-m-d\TH:i:s.vP'),
                "binary_mode" => true,
            ], $requestOptions);

            $checkoutUrl = $this->mpConfig->isTestMode() ? $preference->sandbox_init_point : $preference->init_point;

            $payment
                ->setGatewaySessionId($preference->id)
                ->setCheckoutUrl($checkoutUrl)
                ->setExpiresAt($expiresAt)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->persist($payment);
            $this->em->flush();

            return $payment;

        } catch (\Exception $e) {
            $this->checkoutLogger->error('[MP-CARD] Erro na preferência', [
                'error' => $e->getMessage()
            ]);
            $this->em->remove($payment);
            $this->em->flush();
            throw $e;
        }
    }
}