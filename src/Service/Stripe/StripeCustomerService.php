<?php

namespace App\Service\Stripe;

use App\Factory\StripeClientFactory;
use Psr\Log\LoggerInterface;
use Stripe\BillingPortal\Session;
use Stripe\Customer;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException; 

class StripeCustomerService
{
    private StripeClient $client;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger
    ) { 
        $this->client = $this->stripeClientFactory->create();
    }

    /**
     * Valida e extrai o ID do cliente Stripe de um objeto Customer ou string.
     *
     * @param \Stripe\Customer|string|null $customer O objeto Customer da Stripe ou o ID do cliente.
     * @return string|null O ID do cliente Stripe ou null se inválido.
     */
    public function validateCustomerId(\Stripe\Customer|string|null $customer): ?string
    {
        if (!$customer) {
            return null;
        }

        // Se já é uma string, usa diretamente. Se é um objeto, tenta pegar o ID.
        $customerId = is_string($customer) ? $customer : $customer->id ?? null;

        if (!$customerId) {
            $this->logger->warning('Tentativa de validar Customer ID Stripe resultou em ID vazio/nulo.', ['customer_input' => $customer]);
            return null;
        }

        return $customerId;
    }

    /**
     * Recupera um objeto Customer da Stripe pelo seu ID.
     *
     * @param \Stripe\Customer|string|null $customer O objeto Customer da Stripe ou o ID do cliente.
     * @return Customer|null O objeto Customer recuperado ou null em caso de erro.
     */
    public function retrieveCustomer(\Stripe\Customer|string|null $customer): ?Customer
    {
        $customerId = $this->validateCustomerId($customer);

        if (!$customerId) {
            $this->logger->info('Não foi possível recuperar cliente Stripe: ID de cliente inválido ou ausente.');
            return null; // Já logado em validateCustomerId se for o caso
        }

        try {
            return $this->client->customers->retrieve($customerId);
        } catch (ApiErrorException $e) { // Captura específica de erro da API Stripe
            $this->logger->error('Erro na API Stripe ao recuperar cliente: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'stripe_error_code' => $e->getStripeCode(),
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        } catch (\Throwable $e) { // Captura outras exceções genéricas
            $this->logger->error('Erro inesperado ao recuperar cliente do Stripe: ' . $e->getMessage(), [
                'customer_id' => $customerId,
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Busca o cliente no Stripe pelo e-mail, e opcionalmente por user_id nos metadados.
     * Prioriza a busca por user_id se fornecido.
     *
     * @param string $email O e-mail do cliente a ser buscado.
     * @param string|null $userId O ID do usuário local (se aplicável), para buscar nos metadados.
     * @return Customer|null O objeto Customer encontrado ou null se não encontrado.
     */
    private function search(string $email, ?string $userId = null): ?Customer
    {
        try {
            // Prioriza a busca por user_id nos metadados se userId for fornecido
            if ($userId !== null && $userId !== '') {
                $customersById = $this->client->customers->search([
                    'query' => 'metadata[\'user_id\']:"' . $userId . '"',
                    'limit' => 1,
                ]);

                if (!empty($customersById->data)) {
                    $this->logger->info(sprintf('Cliente Stripe encontrado por user_id "%s".', $userId));
                    return $customersById->data[0];
                }
                $this->logger->info(sprintf('Cliente Stripe não encontrado por user_id "%s". Tentando por e-mail.', $userId));
            }

            // Busca por e-mail (fallback ou primeira opção se userId não fornecido)
            $customersByEmail = $this->client->customers->search([
                'query' => 'email:"' . $email . '"',
                'limit' => 1,
            ]);

            if (!empty($customersByEmail->data)) {
                $this->logger->info(sprintf('Cliente Stripe encontrado por e-mail "%s".', $email));
                return $customersByEmail->data[0];
            }

            $this->logger->info(sprintf('Cliente Stripe não encontrado para o e-mail "%s" e user_id "%s".', $email, $userId ?? 'null'));
            return null;

        } catch (ApiErrorException $e) {
            $this->logger->error('Erro na API Stripe ao buscar cliente: ' . $e->getMessage(), [
                'email' => $email,
                'userId' => $userId,
                'stripe_error_code' => $e->getStripeCode(),
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Erro inesperado ao buscar cliente no Stripe: ' . $e->getMessage(), [
                'email' => $email,
                'userId' => $userId,
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Cria um cliente no Stripe, ou retorna um existente se já encontrado por e-mail ou user_id.
     *
     * @param string $email O e-mail do cliente.
     * @param string $userId O ID do usuário local associado.
     * @param string $fullName O nome completo do usuário.
     * @return Customer O objeto Customer criado ou existente no Stripe.
     * @throws \RuntimeException Se não for possível criar ou encontrar o cliente após múltiplas tentativas.
     */
    public function create(string $email, string $userId, string $fullName): Customer 
    {
        $this->logger->info(sprintf('Tentando criar/recuperar cliente Stripe para e-mail: %s, user_id: %s', $email, $userId));

        // Verifica se o cliente já existe antes de tentar criar
        $customer = $this->search($email, $userId);
        if ($customer) {
            $this->logger->info(sprintf('Cliente Stripe "%s" encontrado (existente) para e-mail: %s.', $customer->id, $email));
            return $customer;
        }

        // Se não existir, tenta criar um novo cliente no Stripe
        try {
            $customer = $this->client->customers->create([
                'description' => 'Customer for Urbyn User ID: ' . $userId,
                'email' => $email,
                'name' => $fullName,
                'metadata' => [
                    'user_id' => $userId,
                    'user_email' => $email
                ],
            ]);
            $this->logger->info(sprintf('Novo cliente Stripe "%s" criado para e-mail: %s.', $customer->id, $email));
            return $customer;

        } catch (ApiErrorException $e) {
            $this->logger->error('Erro na API Stripe ao criar cliente: ' . $e->getMessage(), [
                'email' => $email,
                'userId' => $userId,
                'stripe_error_code' => $e->getStripeCode(),
                'exception_message' => $e->getMessage(),
            ]);
            throw new \RuntimeException(sprintf('Falha ao criar cliente Stripe para %s: %s', $email, $e->getMessage()), 0, $e);
        } catch (\Exception $e) {
            $this->logger->error('Erro inesperado ao criar cliente no Stripe: ' . $e->getMessage(), [
                'email' => $email,
                'userId' => $userId,
                'exception_message' => $e->getMessage(),
            ]);
            throw new \RuntimeException(sprintf('Erro inesperado ao criar cliente Stripe para %s: %s', $email, $e->getMessage()), 0, $e);
        }
    }

    /**
     * Atualiza um cliente existente no Stripe.
     *
     * @param string $stripeCustomerId O ID do cliente Stripe a ser atualizado.
     * @param array $data Os dados a serem atualizados (ex: ['email' => 'novo@email.com', 'name' => 'Novo Nome']).
     * @return Customer|null O objeto Customer atualizado ou null em caso de erro na API.
     */
    public function update(string $stripeCustomerId, array $data): ?Customer
    {
        $this->logger->info(sprintf('Tentando atualizar cliente Stripe "%s" com dados: %s', $stripeCustomerId, json_encode($data)));

        $customer = $this->retrieveCustomer($stripeCustomerId);
        if (!$customer) {
            $this->logger->warning(sprintf('Cliente Stripe "%s" não encontrado para atualização.', $stripeCustomerId));
            return null;
        }

        try {
            return $this->client->customers->update($customer->id, $data);
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro na API Stripe ao atualizar cliente: ' . $e->getMessage(), [
                'customerId' => $customer->id,
                'data' => $data,
                'stripe_error_code' => $e->getStripeCode(),
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Erro inesperado ao atualizar cliente no Stripe: ' . $e->getMessage(), [
                'customerId' => $customer->id,
                'data' => $data,
                'exception_message' => $e->getMessage(),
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

    /**
     * Cria uma sessão do portal de faturamento da Stripe para um cliente.
     *
     * @param string $stripeCustomerId O ID do cliente Stripe.
     * @param string $returnUrl A URL para onde o cliente será redirecionado após sair do portal.
     * @return Session|null O objeto Session do Billing Portal ou null em caso de erro.
     */
    public function createBillingPortalSession(string $stripeCustomerId, string $returnUrl): ?Session
    {
        $this->logger->info(sprintf('Tentando criar sessão do portal de faturamento para cliente Stripe "%s" com return_url: %s', $stripeCustomerId, $returnUrl));

        try {
            $session = $this->client->billingPortal->sessions->create([
                'customer' => $stripeCustomerId,
                'return_url' => $returnUrl,
            ]);
            $this->logger->info(sprintf('Sessão do portal de faturamento criada com sucesso para cliente Stripe "%s": %s', $stripeCustomerId, $session->url));
            return $session;
        } catch (ApiErrorException $e) {
            $this->logger->error('Erro na API Stripe ao criar sessão do portal de faturamento: ' . $e->getMessage(), [
                'customer_id' => $stripeCustomerId,
                'return_url' => $returnUrl,
                'stripe_error_code' => $e->getStripeCode(),
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        } catch (\Exception $e) {
            $this->logger->error('Erro inesperado ao criar sessão do portal de faturamento no Stripe: ' . $e->getMessage(), [
                'customer_id' => $stripeCustomerId,
                'return_url' => $returnUrl,
                'exception_message' => $e->getMessage(),
            ]);
            return null;
        }
    }
}