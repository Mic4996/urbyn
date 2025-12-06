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
     * @return bool Retorna true se o item foi adicionado com sucesso.
     */
    public function addInvoiceItem(string $customerId, int $amountInCents, string $description, string $currency = 'brl'): bool
    {
        try {
            $this->stripeClient->invoiceItems->create([
                'customer' => $customerId,
                'amount' => $amountInCents,
                'currency' => $currency,
                'description' => $description
            ]);
            return true;
        } catch (\Exception $e) {
            // Logar o erro aqui para fins de depuração
            $this->logger->error('Erro ao adicionar item à fatura: ' . $e->getMessage(), ['exception' => $e]);
            return false;
        }
    }
}