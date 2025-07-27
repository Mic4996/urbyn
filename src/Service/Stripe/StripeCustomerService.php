<?php

namespace App\Service\Stripe;

use App\Factory\StripeClientFactory;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Customer;

class StripeCustomerService
{
    /**
     * @var StripeClient
     */
    private StripeClient $client;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger
    ) { 
        $this->client = $this->stripeClientFactory->create();
    }

    public function validateCustomerId(\Stripe\Customer|string|null $customer): ?string {

        if (!$customer) {
            return null;
        }

        $customerId = is_string($customer) ? $customer : $customer->id ?? null;

        if (!$customerId) {
            return null;
        }

        return $customerId;
    }

    public function retrieveCustomer(\Stripe\Customer|string|null $customer): ?Customer
    {
        $customerId = $this->validateCustomerId($customer);

        if (!$customerId) {
            return null;
        }

        try {
            return $this->client->customers->retrieve($customerId);
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao recuperar cliente do Stripe', [
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function updateDefaultPaymentMethod(\Stripe\Customer|string|null $customer, string $paymentMethodId): bool 
    {
        $customerId = $this->validateCustomerId($customer);

        if (!$customerId) {
            return false;
        }

        try {
            $this->client->customers->update($customerId, [
                'invoice_settings' => [
                    'default_payment_method' => $paymentMethodId,
                ],
            ]);
            return true;
        } catch (\Exception $e) {
            $this->logger->error('Erro ao atualizar o meio de pagamento do cliente no Stripe.', [
                'customer_id' => $customerId,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }
}
