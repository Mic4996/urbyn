<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\Payment;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Entity\Abstracts\AbstractOrder;
use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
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

    public function createPixPayment(AbstractOrder $order, string $cpf, float $platformFee): Payment
    {
        $seller = $order->getSeller();
        $mpAccount = $seller->getConnectedAccountByGateway(Gateway::MERCADOPAGO);

        if (!$mpAccount || !$mpAccount->getAccessToken()) {
            throw new \Exception('Vendedor não possui credenciais do Mercado Pago configuradas.');
        }

        // Criar Registro Local
        $payment = (new Payment())
            ->setGateway(Gateway::MERCADOPAGO)
            ->setAmount($order->getTotalWithAdjustments())
            ->setCurrency('brl')
            ->setStatus(PaymentStatus::CREATED)
            ->setContextType(PaymentContextType::ORDER)
            ->setContextId($order->getId())
            ->setPlatformFee($platformFee)
            ->setRequiresFeeCollection(false)
            ->setConnectedAccount($mpAccount)
            ->setUser($order->getUser())
            ->setDescription(sprintf('Pedido #%d - %s', $order->getId(), $this->globalConfig->getMarketplaceName()));

        $this->em->persist($payment);
        $this->em->flush();

        try {
            $client = new PaymentClient();

            // Configurações da requisição com o Access Token do Vendedor (Produção)
            $requestOptions = new RequestOptions();
            $requestOptions->setAccessToken($mpAccount->getAccessToken());
            $requestOptions->setCustomHeaders([
                "X-Idempotency-Key: pix_order_{$order->getId()}_{$payment->getId()}"
            ]);

            $user = $order->getUser();
            $expiresInMin = $this->globalConfig->getSessionExpirationMinutes();
            $dateDateExpiration = (new \DateTimeImmutable())->modify("+{$expiresInMin} minutes");

            // Payload para o MP (Checkout Transparente)
            $paymentRequest = [
                "transaction_amount" => (float) ($payment->getAmount() / 100),
                "description" => $payment->getDescription(),
                "payment_method_id" => "pix",
                "external_reference" => (string) $payment->getId(),
                "application_fee" => $platformFee,
                "notification_url" => $this->mpConfig->getWebhookUrl(),
                "date_of_expiration" => $dateDateExpiration->format('Y-m-d\TH:i:s.vP'),
                "payer" => [
                    "email" => $user->getEmail(),
                    "first_name" => $user->getFirstName(),
                    "last_name" => $user->getLastName(),
                    "identification" => [
                        "type" => "CPF", 
                        "number" => $cpf
                    ]
                ]
            ];

            $mpPayment = $client->create($paymentRequest, $requestOptions);

            // Extrair dados do QR Code
            $transactionData = $mpPayment->point_of_interaction->transaction_data;

            $payment
                ->setGatewayTransactionId((string) $mpPayment->id)
                ->setPixQrCode($transactionData->qr_code)
                ->setPixQrCodeBase64($transactionData->qr_code_base64)
                ->setCheckoutUrl($transactionData->ticket_url)
                ->setExpiresAt($dateDateExpiration)
                ->setStatus(PaymentStatus::PENDING);

            $this->em->flush();

            return $payment;

        } catch (\Exception $e) {
            
            $details = method_exists($e, 'getApiResponse') ? $e->getApiResponse()->getContent() : $e->getMessage();
            
            $this->checkoutLogger->error('[MP-PIX] Falha na criação do pagamento', [
                'order_id' => $order->getId(),
                'details' => $details
            ]);
            
            // Remove o pagamento local se a API falhar para evitar lixo no banco
            $this->em->remove($payment);
            $this->em->flush();
            
            throw new \Exception("Erro ao gerar Pix: " . $e->getMessage());
        }
    }
}