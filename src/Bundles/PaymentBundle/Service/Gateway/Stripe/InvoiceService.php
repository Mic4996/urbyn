<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

class InvoiceService {

    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Adiciona um novo item à fatura atual de um cliente na Stripe.
     *
     * @param string $customerId ID do cliente na Stripe.
     * @param int $amountInCents Valor a ser cobrado, em centavos.
     * @param string $description Descrição do item na fatura.
     * @param string $currency Moeda (ex: 'brl').
     * @param string|null $idempotencyKey Chave opcional para evitar duplicidade.
     * @return bool Retorna true se o item foi adicionado com sucesso.
     */
    public function addInvoiceItem(
        string $customerId, 
        int $amountInCents, 
        string $description, 
        string $currency = 'brl', 
        ?string $idempotencyKey = null
    ): bool {
        try {
            $params = [
                'customer' => $customerId,
                'amount'   => $amountInCents,
                'currency' => $currency,
                'description' => $description,
            ];

            // Opções da requisição
            $options = $idempotencyKey ? ['idempotency_key' => $idempotencyKey] : [];

            $this->stripeClient->invoiceItems->create($params, $options);
            
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Erro ao adicionar item à fatura Stripe: ' . $e->getMessage(), [
                'customer' => $customerId,
                'exception' => $e
            ]);
            return false;
        }
    }
}