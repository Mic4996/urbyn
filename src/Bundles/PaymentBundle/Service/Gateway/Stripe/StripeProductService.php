<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Exception\UserFacingException;
use App\Bundles\PaymentBundle\Entity\Product as LocalProduct;
use App\Bundles\PaymentBundle\Repository\ProductRepository;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\Product;
use Stripe\StripeClient;

class StripeProductService
{
    private StripeClient $client;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly ProductRepository $productRepository,
        private readonly LoggerInterface $logger
    ) {
        $this->client = $this->stripeClientFactory->create();
    }


    /**
     * Retorna um produto pelo nome, ID local ou ID Stripe.
     */
    public function getProduct(string $identifier): ?LocalProduct
    {
        $product = $this->productRepository->findOneBy(['id' => $identifier]) ??
                   $this->productRepository->findOneBy(['name' => $identifier]) ??
                   $this->productRepository->findOneBy(['stripeId' => $identifier]);
        return $product;
    }



    

    /**
     * Busca produtos por ID, nome parcial ou metadados.
     *
     * @param string $query Texto de busca (pode ser ID ou nome parcial)
     * @param bool $onlyActive Se true, limita aos produtos ativos
     * @return Product[]
     */
    public function findProduct(string $query, bool $onlyActive = true): array
    {
        try {
            // Busca direta por ID
            if (str_starts_with($query, 'prod_')) {
                // Expandir o preço padrão
                $product = $this->client->products->retrieve($query, ['expand' => ['default_price']]);
                return $product ? [$product] : [];
            }

            // Monta a query do Stripe Search API
            $searchQuery = sprintf('name~"%s"', addslashes($query));

            if ($onlyActive) {
                $searchQuery = 'active:"true" AND ' . $searchQuery;
            }

            $response = $this->client->products->search([
                'query' => $searchQuery,
                'limit' => 20,
                'expand' => ['data.default_price'], // Expandir o preço padrão
            ]);

            return $response->data ?? [];
        } catch (ApiErrorException $e) {
            $this->logger->error('[StripeProductService] Erro ao buscar produto.', [
                'query' => $query,
                'exception' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Lista todos os produtos (ou apenas ativos)
     *
     * @return Product[]
     */
    public function listProducts(bool $activeOnly = true): array
    {
        try {
            $params = [
                'expand' => ['data.default_price'],
                'limit' => 100
            ];
            if ($activeOnly) {
                $params['active'] = true;
            }

            $response = $this->client->products->all($params);
            return $response->data ?? [];
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao listar produtos do Stripe', [
                'exception' => $e,
            ]);
            return [];
        }
    }

    public function createProduct(string $name, ?string $description = null, array $metadata = []): Product
    {
        try {
            return $this->client->products->create([
                'name' => $name,
                'description' => $description,
                'active' => true,
                'metadata' => $metadata,
            ]);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            throw new UserFacingException('Não foi possível criar o produto no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('Erro inesperado ao criar produto no Stripe', [
                'name' => $name,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao criar o produto no Stripe.');
        }
    }

    public function updateProduct(string $productId, array $fields): Product
    {
        try {
            return $this->client->products->update($productId, $fields);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            throw new UserFacingException('Não foi possível atualizar o produto no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('Erro inesperado ao atualizar produto no Stripe', [
                'product_id' => $productId,
                'fields' => $fields,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao atualizar o produto no Stripe.');
        }
    }

    public function deleteProduct(string $productId): bool
    {
        try {
            $response = $this->client->products->delete($productId);
            return $response->deleted ?? false;
        } catch (\Stripe\Exception\ApiErrorException $e) {
            throw new UserFacingException('Não foi possível excluir o produto no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('Erro inesperado ao excluir produto no Stripe', [
                'product_id' => $productId,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao excluir o produto no Stripe.');
        }
    }

/*     public function getProduct(string $productId): Product
    {
        try {
            // Expandir o preço padrão
            $params = ['expand' => ['default_price']];
            return $this->client->products->retrieve($productId, $params);
        } catch (\Stripe\Exception\ApiErrorException $e) {
            throw new UserFacingException('Não foi possível recuperar o produto no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('Erro inesperado ao recuperar produto no Stripe', [
                'product_id' => $productId,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao recuperar o produto no Stripe.');
        }
    } */

    /**
     * Lista todos os produtos locais do banco de dados.
     *
     * @return LocalProduct[]
     */
    public function listLocalProducts(): array
    {
        return $this->productRepository->findAll();
    }
}