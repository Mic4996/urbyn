<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Common\RequestOptions;
use Psr\Log\LoggerInterface;

class MercadoPagoPixService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MercadoPagoGatewayConfig $mpConfig,
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly LoggerInterface $checkoutLogger
    ) {}

    public function createPixPayment(
        MercadoPagoConnectAccount $mpAccount, 
        Payment $payment, 
        Payer $payer, 
        string $idempotencyKey
    ): Payment {
        try {
            $client = new PaymentClient();

            $requestOptions = new RequestOptions();
            $requestOptions->setAccessToken($mpAccount->getAccessToken());
            $requestOptions->setCustomHeaders([
                "X-Idempotency-Key: {$idempotencyKey}"
            ]);

            $expiresInMin = $this->globalConfig->getSessionExpirationMinutes();
            // Criamos a data de expiração com fuso horário correto
            $dateExpiration = (new \DateTimeImmutable())->modify("+{$expiresInMin} minutes");

            // No Urbyn, valores são centavos. MP espera float (ex: 150.00)
            $amount = (float) ($payment->getAmount() / 100);
            
            // application_fee (Taxa do Urbyn)
            $platformFee = $payment->getPlatformFee() > 0 ? (float) ($payment->getPlatformFee() / 100) : null;

            $paymentRequest = [
                "transaction_amount" => $amount,
                "description" => $payment->getDescription() ?: "Pagamento Urbyn #{$payment->getId()}",
                "payment_method_id" => "pix",
                "external_reference" => (string) $payment->getId(),
                "application_fee" => $platformFee,
                "notification_url" => $this->mpConfig->getWebhookUrl(),
                // Formato ISO 8601 compatível com Mercado Pago
                "date_of_expiration" => $dateExpiration->format('Y-m-d\TH:i:s.vP'),
                "payer" => $payer->toArray(),
                "installments" => 1,
            ];

            // Remove nulos para evitar erro de validação na SDK
            $paymentRequest = array_filter($paymentRequest, fn($v) => !is_null($v));

            $mpPayment = $client->create($paymentRequest, $requestOptions);

            // Validação de segurança dos dados de retorno
            if (!isset($mpPayment->point_of_interaction->transaction_data)) {
                throw new \Exception("A resposta do Mercado Pago não contém dados de transação PIX.");
            }

            $transactionData = $mpPayment->point_of_interaction->transaction_data;

            $payment
                ->setGatewayTransactionId((string) $mpPayment->id)
                ->setPixQrCode($transactionData->qr_code)
                ->setPixQrCodeBase64($transactionData->qr_code_base64)
                ->setCheckoutUrl($transactionData->ticket_url)
                ->setExpiresAt($dateExpiration)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->persist($payment);
            $this->em->flush();

            return $payment;

        } catch (\Exception $e) {
            $apiResponse = method_exists($e, 'getApiResponse') ? $e->getApiResponse()->getContent() : null;
            
            $this->checkoutLogger->error('[MP-PIX] Erro na criação', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage(),
                'api_details' => $apiResponse,
                // Logar o payload enviado ajuda MUITO a achar erros de CPF/Data
                'payload_sent' => $paymentRequest ?? 'N/A' 
            ]);

            // Soft delete ou remoção para não travar o fluxo do cliente
            $this->em->remove($payment);
            $this->em->flush();
            
            throw new UserFacingException("Não foi possível gerar o PIX no momento. Tente novamente.");
        }
    }
}