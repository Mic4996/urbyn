<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\PaymentRefund;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Enum\RefundStatus;
use App\Bundles\PaymentBundle\Factory\MercadoPagoConfigFactory;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Enum\OrderActionSource;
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
    public function refund(Payment $payment, string $reason, OrderActionSource $source): bool
    {
        // Validações Preliminares
        if (!$payment->isPaid()) {
            $this->logger->warning("Tentativa de estorno em pagamento não aprovado ID: {$payment->getId()}");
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
            $amount = ($source === OrderActionSource::SELLER) 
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
    private function executeRefund(PaymentRefund $refund, string $reason, OrderActionSource $source): bool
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

        } catch (\Exception $e) {
            $this->handleRefundError($refund, $e->getMessage());
            return false;
        }
    }

    private function handleRefundError(PaymentRefund $refund, string $errorMessage): void
    {
        $refund->addErrorLog($errorMessage);
        
        // Exemplo Stripe: "balance_insufficient"
        if (str_contains(strtolower($errorMessage), 'insufficient')) {
            $refund->setStatus(RefundStatus::RETRY_SCHEDULED);
            // Agenda para daqui a 24h
            $refund->setNextAttemptAt(new \DateTime('+24 hours'));
        } else {
            // Outros erros (ex: chaves inválidas, transação expirada)
            $refund->setStatus(RefundStatus::FAILED_CRITICAL);
        }

        $this->logger->error("Erro no Refund ID {$refund->getId()}: {$errorMessage}");
        $this->em->flush();
    }

/*     private function refundStripe(Payment $payment, string $reason, OrderActionSource $source): bool
    {
        $stripe = $this->stripeClientFactory->create();
        
        // Cálculo do valor a ser devolvido ao CLIENTE
        // Se o lojista cancelou: Devolvemos TUDO (o lojista perde a taxa já coletada) via StripeFeeCollectorService.
        // Se o cliente cancelou: Devolvemos apenas o LÍQUIDO (sem taxa de processamento stripe e a comissão da plataforma).
        $refundAmount = ($source === OrderActionSource::SELLER)
            ? $payment->getAmount()     // Valor Total (Ex: R$ 100)
            : $payment->getNetAmount(); // Valor Líquido (Ex: R$ 90)

        $params = [
            'payment_intent' => $payment->getGatewayTransactionId(),
            'amount' => (int) ($refundAmount * 100), // Stripe em centavos
            'reason' => 'requested_by_customer',
            'refund_application_fee' => false, // O seu lucro e a taxa coletada ficam com você
            'reverse_transfer' => true,        // Puxa o saldo da conta do lojista
        ];

        try {
            $stripe->refunds->create($params);

            if ($source === OrderActionSource::SELLER) {
                $payment->setFeeCollectionStatus(PaymentFeeCollectionStatus::COLLECTED);
            }

            return true;
        } catch (\Exception $e) {
            $this->logger->error("Erro no estorno Urbyn: " . $e->getMessage());
            return false;
        }
    } */

    private function refundStripe(PaymentRefund $refund, string $reason, OrderActionSource $source): bool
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