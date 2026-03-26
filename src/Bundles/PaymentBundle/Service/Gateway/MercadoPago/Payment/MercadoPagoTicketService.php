<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\DTO\Payer;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPayerMapper;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Payment\PaymentClient;
use MercadoPago\Client\Common\RequestOptions;
use Psr\Log\LoggerInterface;

class MercadoPagoTicketService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MercadoPagoGatewayConfig $mpConfig,
        private readonly MercadoPagoPayerMapper $payerMapper,
        private readonly LoggerInterface $checkoutLogger
    ) {}

    public function createTicketPayment(
        MercadoPagoConnectAccount $mpAccount, 
        Payment $payment, 
        Payer $payer, 
        \DateTime $expiresAt, 
        string $idempotencyKey
    ): Payment {
        try {
            $client = new PaymentClient();

            $requestOptions = new RequestOptions();
            $requestOptions->setAccessToken($mpAccount->getAccessToken());
            $requestOptions->setCustomHeaders([
                "X-Idempotency-Key: {$idempotencyKey}"
            ]);

            $amount = (float) ($payment->getAmount() / 100);
            $platformFee = $payment->getPlatformFee() > 0 ? (float) ($payment->getPlatformFee() / 100) : null;
            $payerData = $this->payerMapper->map($payer);

            $paymentRequest = [
                "transaction_amount" => $amount,
                "description" => $payment->getDescription() ?: "Boleto Urbyn #{$payment->getId()}",
                "payment_method_id" => "bolbradesco", // ID padrão para boleto no Brasil
                "external_reference" => (string) $payment->getId(),
                "application_fee" => $platformFee,
                "notification_url" => $this->mpConfig->getWebhookUrl(),
                "date_of_expiration" => $expiresAt->format('Y-m-d\TH:i:s.vP'),
                "payer" => $payerData
            ];

            // Remove nulos
            $paymentRequest = array_filter($paymentRequest, fn($v) => !is_null($v));

            $mpPayment = $client->create($paymentRequest, $requestOptions);

            // ID da Transação
            $gatewayId = (string) $mpPayment->id;

            // Linha Digitável (A que o usuário copia e cola no banco)
            // Usamos a digitable_line que é o padrão para boletos brasileiros
            $digitableLine = $mpPayment->transaction_details->digitable_line ?? null;

            // URL do PDF do Boleto
            $ticketUrl = $mpPayment->transaction_details->external_resource_url ?? null;

            $payment
                ->setGatewayTransactionId($gatewayId)
                ->setTicketBarcode($digitableLine)
                ->setTicketPdfUrl($ticketUrl)
                ->setCheckoutUrl($ticketUrl)
                ->setExpiresAt($expiresAt)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->persist($payment);
            $this->em->flush();

            return $payment;

        } catch (\Exception $e) {
            $apiResponse = method_exists($e, 'getApiResponse') ? $e->getApiResponse()->getContent() : null;
            
            $this->checkoutLogger->error('[MP-TICKET] Erro na criação de Boleto', [
                'payment_id' => $payment->getId(),
                'error' => $e->getMessage(),
                'api_details' => $apiResponse,
                'payload_sent' => $paymentRequest ?? 'N/A' 
            ]);

            $this->em->remove($payment);
            $this->em->flush();
            
            throw new UserFacingException("Não foi possível gerar o Boleto no momento. Tente novamente.");
        }
    }
}