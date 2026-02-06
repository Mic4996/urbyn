<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\PaymentRefund;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Enum\ActionSource;
use Doctrine\ORM\EntityManagerInterface;
use MercadoPago\Client\Payment\PaymentRefundClient;
use MercadoPago\Exceptions\MPApiException;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;

class PaymentRefundService
{
    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly MercadoPagoConfigFactory $mpConfigFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Ponto de entrada para iniciar ou retomar um reembolso.
     */
    public function refund(Payment $payment, string $reason, ActionSource $source): bool
    {
        // Validações Preliminares
        if (!$payment->isPaid()) {
            $this->logger->error("Tentativa de estorno em pagamento não aprovado ID: {$payment->getId()}");
            return false;
        }

        // Verifica se já existe um reembolso concluído ou em processamento
        $latestRefund = $payment->getLatestRefund();
        
        if ($latestRefund && $latestRefund->getStatus() === RefundStatus::COMPLETED) {
            $this->logger->info("Pagamento ID: {$payment->getId()} já foi estornado anteriormente.");
            return true; 
        }

        // Cria a entidade de Refund se não existir (ou se a anterior falhou criticamente e queremos tentar nova)
        if (!$latestRefund || $latestRefund->getStatus() === RefundStatus::FAILED_CRITICAL) {
            
            // Cálculo do valor a ser devolvido ao CLIENTE
            // Se o lojista cancelou: Devolvemos TUDO (o lojista perde a taxa já coletada) via StripeFeeCollectorService.
            // Se o cliente cancelou: Devolvemos apenas o LÍQUIDO (sem taxa de processamento stripe e a comissão da plataforma).
            $amount = ($source === ActionSource::SELLER) 
                ? $payment->getAmount() 
                : $payment->getNetAmount();

            $latestRefund = new PaymentRefund($payment, $amount);
            $this->em->persist($latestRefund);
            $this->em->flush(); // Garante que temos o ID do Refund antes de ir ao Gateway
        }

        // Execução do Estorno
        return $this->executeRefund($latestRefund, $reason, $source);
    }

    /**
     * Lógica interna de execução com Gateway
     */
    private function executeRefund(PaymentRefund $refund, string $reason, ActionSource $source): bool
    {
        $payment = $refund->getPayment();
        $refund->setStatus(RefundStatus::PROCESSING);
        $refund->incrementAttempts();
        $this->em->flush();

        try {
            $success = match ($payment->getGatewayName()) {
                Gateway::STRIPE->value => $this->refundStripe($refund, $reason, $source),
                Gateway::MERCADOPAGO->value => $this->refundMercadoPago($refund, $reason),
                default => throw new \InvalidArgumentException("Gateway não suportado."),
            };

            if ($success) {
                $refund->setStatus(RefundStatus::COMPLETED);
                $payment->setStatus(PaymentStatus::REFUNDED);
            }
            
            $this->em->flush();
            return $success;

        } catch (\Throwable $e) {
            $this->handleRefundError($refund, $e);
            return false;
        }
    }

    /**
     * Tratamento de erro especializado por Gateway
     */
    private function handleRefundError(PaymentRefund $refund, \Throwable $exception): void
    {
        $message = $exception->getMessage();
        $refund->addErrorLog($message);
        
        $shouldRetry = false;
        $isCritical = true; // Por padrão, erros de API são críticos

        // --- LÓGICA STRIPE ---
        if ($exception instanceof ApiErrorException) {
            if ($exception->getStripeCode() === 'balance_insufficient') {
                $shouldRetry = true;
                $isCritical = false;
            }
        }

        // --- LÓGICA MERCADO PAGO ---
        if ($exception instanceof MPApiException) {
            $apiResponse = $exception->getApiResponse();
            $content = $apiResponse?->getContent();
            
            // O MP costuma enviar o código dentro de um array de 'cause' ou no corpo principal
            $mpErrorCode = $content['cause'][0]['code'] ?? $content['error_code'] ?? null;

            $shouldRetry = match ((string)$mpErrorCode) {
                // Se o saldo for insuficiente ou a ação não for válida agora (pode ser delay de processamento)
                '2063', 'insufficient_amount' => true,
                default => false
            };

            // Erros que indicam que nunca vai funcionar (Não adianta tentar de novo)
            $isCritical = match ((string)$mpErrorCode) {
                '2024', '15016' => true, // Pagamento muito antigo (MP tem limite de dias para estorno)
                '3024', '4295'  => true, // Estorno parcial não suportado para esta transação
                '4296'          => false, // Já foi estornado
                default => true
            };

            // Caso especial: Já estornado
            if ($mpErrorCode === '4296') {
                $refund->setStatus(RefundStatus::COMPLETED);
                $this->em->flush();
                return;
            }
        }

        // --- APLICAÇÃO DO ESTADO FINAL ---
        if ($shouldRetry) {
            $refund->setStatus(RefundStatus::RETRY_SCHEDULED);
            $refund->setNextAttemptAt(new \DateTimeImmutable('+24 hours'));
            $this->logger->debug("[Refund] Erro temporário no Gateway. Agendado para 24h.", ['code' => $mpErrorCode ?? 'n/a']);
        } elseif ($isCritical) {
            $refund->setStatus(RefundStatus::FAILED_CRITICAL);
            $this->logger->error("[Refund] Erro impeditivo no estorno.", ['message' => $message]);
        }

        $this->em->flush();
    }

    private function refundStripe(PaymentRefund $refund, string $reason, ActionSource $source): bool
    {
        $payment = $refund->getPayment();
        $stripe = $this->stripeClientFactory->create();

        // No Stripe Connect, se não enviarmos o amount, ele estorna o total.
        // Mas como já calculamos o valor (Total ou Líquido) no service e salvamos no $refund,
        // usamos o valor exato da entidade convertido para centavos.
        $params = [
            'payment_intent' => $payment->getGatewayTransactionId(),
            'amount' => (int) round($refund->getAmount() * 100), 
            'reason' => 'requested_by_customer',
            'refund_application_fee' => false, // Mantemos seu lucro e taxa coletada
            'reverse_transfer' => true,        // Puxa o saldo do lojista
            'metadata' => [
                'urbyn_refund_id' => $refund->getId(),
                'reason_text' => $reason
            ]
        ];

        try {
            // Chamada oficial à API do Stripe
            $stripeResponse = $stripe->refunds->create($params);

            // Salvamos o ID oficial do estorno gerado pelo Stripe (re_...)
            $refund->setGatewayRefundId($stripeResponse->id);

            return true;
        } catch (ApiErrorException $e) {
            // Lançamos a exceção para que o executeRefund capture e trate (handleRefundError)
            // Isso permite identificar se o erro foi "insufficient_balance" para agendar retentativa.
            throw new \Exception($e->getMessage());
        }
    }

    private function refundMercadoPago(PaymentRefund $refund, string $reason): bool
    {
        $payment = $refund->getPayment();

        $this->mpConfigFactory->configurePlatform();
        $client = new PaymentRefundClient();
        
        try {
            $client->refund((int)$payment->getGatewayTransactionId(), $refund->getAmount());
        } catch (MPApiException $e) {
            throw new \Exception($e->getMessage());
        }
        return true;
    }
}