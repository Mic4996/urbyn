<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\StripeSyncHandlerInterface;
use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Entity\Embedded\RecurringOptions;
use App\Bundles\PaymentBundle\Entity\Price;
use App\Bundles\PaymentBundle\Entity\Product;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Exception\StripeSyncException;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

/**
 * Responsável por sincronizar a entidade local Price com o Stripe.
 */
class PriceSyncService implements StripeSyncHandlerInterface
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Envia (push) um preço local para o Stripe.
     */
    public function push(StripeSyncableInterface $entity): StripeSyncableInterface
    {
        if (!$entity instanceof Price) {
            throw new \InvalidArgumentException('PriceSyncService aceita apenas instâncias de Price.');
        }

        $product = $entity->getProduct();
        if (!$product || !$product->getStripeId()) {
            throw new StripeSyncException('O preço precisa estar vinculado a um produto sincronizado no Stripe.');
        }

        try {
            $payload = [
                'unit_amount' => $entity->getUnitAmount(),
                'currency' => $entity->getCurrency(),
                'recurring' => [
                    'usage_type' => $entity->getRecurring()?->getUsageType()->value,
                    'interval' => $entity->getRecurring()?->getIntervalType()->value,
                    'interval_count' => $entity->getRecurring()?->getIntervalCount() ?? 1,
                ],
                'nickname' => $entity->getNickname(),
                'active' => $entity->isActive(),
                'product' => $product->getStripeId(),
                'metadata' => $entity->getMetadata() ?? [],
            ];

            $this->logger->info('⬆️  Enviando preço para Stripe', [
                'localId' => $entity->getId(),
                'product' => $product->getName(),
                'payload' => $payload,
            ]);

            // Cria ou atualiza
            if ($entity->getStripeId()) {
                // Nota: Stripe não permite atualizar tudo em um preço — pode precisar criar outro.
                $stripePrice = $this->stripeClient->prices->update($entity->getStripeId(), [
                    'active' => $entity->isActive(),
                    'metadata' => $entity->getMetadata() ?? [],
                ]);
            } else {
                $stripePrice = $this->stripeClient->prices->create(
                    array_filter($payload)
                );
                $entity->setStripeId($stripePrice->id);
            }

            $entity->markSynced(SyncDirection::PUSH, 'system:stripe:push', $payload);
            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->info('✅ Preço sincronizado com sucesso', [
                'localId' => $entity->getId(),
                'stripeId' => $entity->getStripeId(),
                'syncHash' => $entity->getLastSyncHash(),
            ]);

            return $entity;

        } catch (\Throwable $e) {
            $entity->setSyncStatus(SyncStatus::FAILED);
            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->error('❌ Erro ao enviar preço para Stripe', [
                'error' => $e->getMessage(),
                'localId' => $entity->getId(),
            ]);

            throw new StripeSyncException(
                'Erro ao sincronizar preço com o Stripe: ' . $e->getMessage(),
                get_class($entity),
                (string) $entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }

    /**
     * Reflete um preço do Stripe localmente, criando ou atualizando conforme necessário.
     */
    public function reflectsLocal(string $stripeId): Price {
        try {
            $stripePrice = $this->stripeClient->prices->retrieve($stripeId);
            return $this->findOrCreateLocal($stripePrice);
        } catch (\Throwable $e) {
            throw new StripeSyncException(
                'Erro ao refletir preço local do Stripe: ' . $e->getMessage(),
                Price::class,
                null,
                $stripeId,
                $e
            );
        }
    }

    /**
     * Importa (pull) um preço do Stripe e reflete localmente.
     */
    public function pull(string $stripeId): StripeSyncableInterface
    {
        try {
            $stripePrice = $this->stripeClient->prices->retrieve($stripeId);

            $payload = [
                'unit_amount' => $stripePrice->unit_amount,
                'currency' => $stripePrice->currency,
                'recurring' => [
                    'usage_type' => $stripePrice->recurring->usage_type ?? null,
                    'interval' => $stripePrice->recurring->interval ?? null,
                    'interval_count' => $stripePrice->recurring->interval_count ?? 1,
                ],
                'nickname' => $stripePrice->nickname,
                'active' => $stripePrice->active,
                'metadata' => $stripePrice->metadata?->toArray() ?? [],
            ];

            $price = $this->findOrCreateLocal($stripePrice, $payload);
            $productRepo = $this->em->getRepository(Product::class);
            $product = $productRepo->findOneBy(['stripeId' => $stripePrice->product]);

            if (!$product) {
                $this->logger->warning("Produto não encontrado para o preço {$stripePrice->id}");
            }

            $price
                ->setProduct($product);

            $this->em->persist($price);
            $this->em->flush();

            $this->logger->info('⬇️ Preço importado do Stripe', [
                'stripeId' => $stripeId,
                'localId' => $price->getId(),
                'syncHash' => $price->getLastSyncHash(),
            ]);

            return $price;

        } catch (\Throwable $e) {
            throw new StripeSyncException(
                'Erro ao importar preço do Stripe: ' . $e->getMessage(),
                Price::class,
                null,
                $stripeId,
                $e
            );
        }
    }

    /**
     * Cria ou obtém o Price local equivalente a um Price do Stripe.
     */
    private function findOrCreateLocal(\Stripe\Price $stripePrice, array $payload = []): Price
    {
        $repo = $this->em->getRepository(Price::class);
        $existing = $repo->findOneBy(['stripeId' => $stripePrice->id]);
        if ($existing) {
            return $existing;
        }

        $recurring = (new RecurringOptions())
            ->setUsageType($stripePrice->recurring->usage_type ?? null)
            ->setIntervalType($stripePrice->recurring->interval ?? null)
            ->setIntervalCount($stripePrice->recurring->interval_count ?? 1)
            ->setTrialPeriodDays($stripePrice->recurring->trial_period_days ?? null);

        return (new Price())
            ->setStripeId($stripePrice->id)
            ->setUnitAmount($stripePrice->unit_amount)
            ->setCurrency(strtoupper($stripePrice->currency))
            ->setRecurring($recurring)
            ->setNickname($stripePrice->nickname)
            ->setActive($stripePrice->active)
            ->setMetadata($stripePrice->metadata?->toArray() ?? [])
            ->markSynced(SyncDirection::PULL, 'system:stripe:pull', $payload);
    }

     /**
     * Lista todos os preços do Stripe e importa cada um, tratando falhas em lote.
     */
    public function pullAll(): array
    {
        $totalProcessedCount = 0;
        $totalSuccessfulCount = 0;
        $failedAttempts = [];
        $startingAfter = null;

        do {
            // Prepara os parâmetros da requisição
            $params = array_filter([
                'limit' => 100,
                'starting_after' => $startingAfter,
                'expand' => ['data.product'], // Manter o expand para ter dados completos
            ]);
            
            // Chama a API do Stripe
            $page = $this->stripeClient->prices->all($params);
            
            // Processa cada preço na página
            foreach ($page->data as $stripePrice) {
                $totalProcessedCount++; 
                
                try {
                    // Chama o pull individual
                    $this->pull($stripePrice->id);
                    $totalSuccessfulCount++;
                    
                } catch (StripeSyncException $e) {
                    // Captura exceções esperadas (ex: falha de validação no pull)
                    $this->logger->error("❌ Falha ao sincronizar Preço do Stripe.", [
                        'stripeId' => $stripePrice->id,
                        'error'    => $e->getMessage(),
                        'trace'    => $e->getPrevious()?->getMessage() ?? 'N/A'
                    ]);
                    $failedAttempts[] = $stripePrice->id;
                } catch (\Throwable $e) {
                    // Captura qualquer outra exceção inesperada (ex: erro de API)
                    $this->logger->error("❌ Erro inesperado no Stripe Sync (Price).", [
                        'stripeId' => $stripePrice->id,
                        'error'    => $e->getMessage(),
                    ]);
                    $failedAttempts[] = $stripePrice->id;
                }
            }

            // Configura o ponteiro para a próxima página
            $startingAfter = end($page->data)?->id;

        } while ($page->has_more);

        // Retorna as métricas detalhadas para o módulo de console
        return [
            'total_processed' => $totalProcessedCount,
            'total_successful' => $totalSuccessfulCount,
            'failed_ids' => $failedAttempts,
        ];
    }

    /**
     * Deleta um preço no Stripe.
     */
    public function delete(StripeSyncableInterface $entity): bool
    {
        if (!$entity instanceof Price) {
            throw new \InvalidArgumentException('PriceSyncService aceita apenas instâncias de Price.');
        }

        if (!$entity->getStripeId()) {
            $this->logger->warning('Tentativa de deletar preço sem Stripe ID', [
                'localId' => $entity->getId(),
            ]);
            return false;
        }

        try {
            $this->stripeClient->prices->update($entity->getStripeId(), ['active' => false]);

            $entity->markUnsynced();
            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->info('🗑️ Preço desativado no Stripe', [
                'localId' => $entity->getId(),
            ]);

            return true;

        } catch (\Throwable $e) {
            throw new StripeSyncException(
                'Erro ao desativar preço no Stripe: ' . $e->getMessage(),
                get_class($entity),
                (string) $entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }

    // push all by product
    public function pushAllByProduct(Product $product): array
    {
        $results = [];
        $prices = $product->getPrices();
        foreach ($prices as $price) {
            try {
                $this->push($price);
                $results[] = [
                    'priceId' => $price->getId(),
                    'status' => 'success',
                ];
            } catch (StripeSyncException $e) {
                $results[] = [
                    'priceId' => $price->getId(),
                    'status' => 'failed',
                    'error' => $e->getMessage(),
                ];
            }
        }
        return $results;
    }
}
