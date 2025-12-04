<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\PriceRepository;
use App\Exception\UserFacingException;
use App\Bundles\PaymentBundle\Entity\Price as LocalPrice;
use Psr\Log\LoggerInterface;
use Stripe\Exception\ApiErrorException;
use Stripe\Price;
use Stripe\StripeClient;

class StripePriceService
{
    private StripeClient $client;

    public function __construct(
        private readonly PriceRepository $priceRepository,
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly LoggerInterface $logger
    ) {
        $this->client = $this->stripeClientFactory->create();
    }
    
    /**
     * Retorna um preço pelo ID local, nickname ou ID Stripe.
     * @param string $identifier
     * @return LocalPrice|null
     */
    public function getPrice(string $identifier): ?LocalPrice
    {
        $price = $this->priceRepository->findOneBy(['id' => $identifier]) ??
                 $this->priceRepository->findOneBy(['nickname' => $identifier]) ??
                 $this->priceRepository->findOneBy(['stripeId' => $identifier]);
        return $price;
    }

    /**
     * Retornar todos os preços locais.
     * @return LocalPrice[]
     */
    public function getAllPrices(): array {
        return $this->priceRepository->findAll();
    }














    /**
     * Cria um novo preço no Stripe.
     */
    public function createPrice(array $data): Price
    {
        try {
            return $this->client->prices->create($data);
        } catch (ApiErrorException $e) {
            throw new UserFacingException('Não foi possível criar o preço no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('[StripePriceService] Erro inesperado ao criar preço.', [
                'data' => $data,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao criar o preço no Stripe.');
        }
    }

    /**
     * Busca um preço por ID.
     */
    public function findPrice(string $id): ?Price
    {
        try {
            // MODIFICADO: Expande o 'product' para obtermos o nome
            return $this->client->prices->retrieve($id, ['expand' => ['product']]);
        } catch (ApiErrorException $e) {
            // Loga o erro, mas retorna null (comportamento esperado de "find")
            $this->logger->error('[StripePriceService] Erro ao buscar preço.', [
                'query' => $id,
                'exception' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Lista preços existentes no Stripe.
     *
     * @param bool $activeOnly Lista apenas preços ativos (default = true)
     * @return Price[]
     */
    public function listPrices(bool $activeOnly = true): array
    {
        try {
            $params = ['limit' => 100, 'expand' => ['data.product']];
            // MODIFICADO: O padrão agora é buscar apenas ativos
            if ($activeOnly) {
                $params['active'] = true;
            }

            $response = $this->client->prices->all($params);
            return $response->data ?? [];
        } catch (\Throwable $e) {
            $this->logger->error('[StripePriceService] Erro ao listar preços.', [
                'exception' => $e,
            ]);
            return [];
        }
    }

    /**
     * Atualiza um preço existente.
     */
    public function updatePrice(string $priceId, array $fields): Price
    {
        try {
            // Garante que o nome do produto seja expandido na resposta
            //$params = ['expand' => ['product']];
            return $this->client->prices->update($priceId, $fields);
        } catch (ApiErrorException $e) {
            throw new UserFacingException('Não foi possível atualizar o preço no Stripe: ' . (string) $e->getMessage());
        } catch (\Throwable $e) {
            $this->logger->error('[StripePriceService] Erro inesperado ao atualizar preço.', [
                'price_id' => $priceId,
                'fields' => $fields,
                'exception' => $e,
            ]);
            throw new UserFacingException('Erro inesperado ao atualizar o preço no Stripe.');
        }
    }

    /**
     * Retorna descrição legível de um preço.
     */
    public function describe(Price $price): string
    {
        $amount = number_format(($price->unit_amount ?? 0) / 100, 2, ',', '.');
        $currency = strtoupper($price->currency);
        $interval = match ($price->recurring?->interval ?? null) {
            'month' => 'mensal',
            'year'  => 'anual',
            'week'  => 'semanal',
            'day'   => 'diário',
            default => 'único'
        };

        return sprintf('%s %s (%s)', $currency, $amount, $interval);
    }
}