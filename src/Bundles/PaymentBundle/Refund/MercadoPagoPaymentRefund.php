<?php

namespace App\Bundles\PaymentBundle\Refund;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\PaymentRefund;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Refund\Registry\PaymentRefundInterface;
use App\Bundles\PaymentBundle\Service\Gateway\MercadoPago\MercadoPagoPaymentService;
use App\Enum\ActionSource;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Common\RequestOptions;
use MercadoPago\Client\Payment\PaymentRefundClient;
use MercadoPago\Exceptions\MPApiException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.payment_refunder')]
class MercadoPagoPaymentRefund implements PaymentRefundInterface
{
    public function __construct(
        private readonly MercadoPagoPaymentService $mpPaymentService,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function supports(Gateway $gateway): bool
    {
        return $gateway === Gateway::MERCADOPAGO;
    }

    public function refund(Payment $payment, ActionSource $source, int $amount, string $reason): bool 
    {
        if (!$payment->isPaid()) {
            $this->logger->error("[MercadoPagoPaymentRefund] Tentativa de estorno em pagamento não aprovado ID: {$payment->getId()}");
            return false;
        }

        $latestRefund = $payment->getLatestRefund();
        
        if ($latestRefund && $latestRefund->getStatus() === RefundStatus::COMPLETED) {
            $this->logger->info("[MercadoPagoPaymentRefund] Pagamento ID: {$payment->getId()} já foi estornado anteriormente.");
            return true; 
        }

        if (!$latestRefund || $latestRefund->getStatus() === RefundStatus::FAILED_CRITICAL) {
            // Se o lojista cancelou: Tudo. Se o cliente: Líquido.
            $refundAmount = $amount > 0 ? $amount : (($source === ActionSource::SELLER) 
                ? $payment->getAmount() 
                : $payment->getNetAmount());

            $latestRefund = new PaymentRefund($payment, $refundAmount);
            $this->em->persist($latestRefund);
            $this->em->flush(); // Precisamos do ID para a Idempotency Key
        }

        return $this->executeRefund($latestRefund, $reason);
    }

    private function executeRefund(PaymentRefund $refund, string $reason): bool
    {
        $payment = $refund->getPayment();
        $refund->setStatus(RefundStatus::PROCESSING);
        $refund->incrementAttempts();
       
        try {

            $client = new PaymentRefundClient();
            
            $accessToken = $this->mpPaymentService->getSellerAccessToken($payment);
            $requestOptions = new RequestOptions(
                access_token: $accessToken, custom_headers: [
                    'X-Idempotency-Key: urbyn_refund_' . $refund->getId()
                ]
            );

            // MP exige o ID do pagamento e o valor em decimal (float)
            $amountToRefund = (float) ($refund->getAmount() / 100);
            $response = $client->refund(
                (int) $payment->getGatewayTransactionId(), 
                $amountToRefund,
                $requestOptions
            );

            if ($response->id) {
                $refund->setGatewayRefundId((string) $response->id);
                $refund->setStatus(RefundStatus::COMPLETED);
                $this->em->persist($refund);
                return true;
            }

            return false;

        } catch (MPApiException $exception) {
            $apiResponse = $exception->getApiResponse();
            $content = $apiResponse?->getContent();
            
            // Extração do código de erro
            $mpErrorCode = (string) ($content['cause'][0]['code'] ?? $content['error'] ?? $content['message'] ?? '');
            
            $refund->addErrorLog("MP Error [{$mpErrorCode}]: " . ($content['message'] ?? $exception->getMessage()));
            
            // Caso especial: Já estornado (Idempotência/Sincronização)
            // Códigos conhecidos: 4296 ou mensagens que indiquem "already refunded"
            if ($mpErrorCode === '4296' || str_contains(strtolower($mpErrorCode), 'already_refunded')) {
                $refund->setStatus(RefundStatus::COMPLETED);
                $this->em->persist($refund);
                return true;
            }

            // Lógica de Retentativa (Retry) - Foco em Saldo Insuficiente
            $shouldRetry = match ($mpErrorCode) {
                '2031', '2063', 'insufficient_amount', 'collector_has_not_enough_money' => true,
                default => false
            };

            // Lógica de Falha Crítica (Não adianta tentar de novo)
            $isCritical = match ($mpErrorCode) {
                '2024', '15016', '3024', '4295', 'invalid_parameter' => true,
                '400', 'bad_request' => true, // Geralmente erro de payload
                default => false // Se não temos certeza, deixamos como falha mas talvez não crítica
            };

            if ($shouldRetry) {
                // Damos 24h para o vendedor vender mais e ter saldo
                $refund->setStatus(RefundStatus::RETRY_SCHEDULED);
                $refund->setNextAttemptAt(new \DateTimeImmutable('+6 hours'));
            } else if ($isCritical) {
                // Se for crítico ou desconhecido, marcamos como falha para intervenção humana
                $refund->setStatus(RefundStatus::FAILED_CRITICAL);
                $refund->getPayment()->setStatus(PaymentStatus::PAID);
                $this->logger->critical("[MP Refund] Falha crítica no estorno ID: {$refund->getId()}", [
                    'code' => $mpErrorCode,
                    'payment_id' => $payment->getId()
                ]);
            }

            $this->em->persist($refund);
            $this->em->flush();

            return false;
        }
    }
}