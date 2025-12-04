<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Contract\StripeSyncHandlerInterface;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Entity\Product;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Exception\StripeSyncException;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use App\Bundles\PaymentBundle\Repository\EntitlementRepository;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Product as StripeProduct;

/**
 * Responsável por sincronizar a entidade local Product com o Stripe.
 */
class ProductSyncService implements StripeSyncHandlerInterface
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly PriceSyncService $priceSyncService,
        private readonly EntitlementSyncService $entitlementSyncService,
        private readonly EntitlementRepository $entitlementRepository,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function getProductRemote(string $stripeProductId): ?StripeProduct {
        try {
            return $this->stripeClient->products->retrieve($stripeProductId);
        } catch (\Exception $e) {
            $this->logger->error('Erro ao recuperar produto do Stripe', [
                'stripeProductId' => $stripeProductId,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }

    /**
     * Envia (push) o produto local para o Stripe.
     */
    public function push(StripeSyncableInterface $entity): StripeSyncableInterface
    {
        if (!$entity instanceof Product) {
            throw new \InvalidArgumentException('ProductSyncService aceita apenas instâncias de Product.');
        }

        if (!$entity->isAutoSyncEnabled()) {
            $this->logger->notice('Produto ignorado (autoSync desativado)', [
                'id' => $entity->getId(),
                'name' => $entity->getName(),
            ]);
            return $entity;
        }

        try {
            $payload = [
                'name' => $entity->getName(),
                'description' => $entity->getDescription(),
                'active' => $entity->isActive(),
                'metadata' => $entity->getMetadata() ?? [],
                'marketing_features' => $entity->getMarketingFeatures() ?? [],
            ];

            $this->logger->info('⬆️  Enviando produto para Stripe', [
                'localId' => $entity->getId(),
                'stripeId' => $entity->getStripeId(),
                'payload' => $payload,
            ]);

            // Criação ou atualização no Stripe
            if ($entity->getStripeId()) {
                // Default Price local Stripe
                if ($entity->getDefaultPrice()) {
                    // Confirmar que o preço esta sincronizado
                    if (!$entity->getDefaultPrice()->getStripeId() || !$entity->getDefaultPrice()->isSynced()) {
                        // Gerar exceção para forçar o usuário a sincronizar o preço primeiro
                        throw new \RuntimeException('O preço padrão associado não está sincronizado com o Stripe.');
                    }
                    $payload['default_price'] = $entity->getDefaultPrice()->getStripeId();
                } else {
                    // Se explicitamente quiser permitir limpar default price:
                    $payload['default_price'] = null;
                }
                $stripeProduct = $this->stripeClient->products->update($entity->getStripeId(), $payload);
            } else {
                $stripeProduct = $this->stripeClient->products->create($payload);
                $entity->setStripeId($stripeProduct->id);
            }

            // Enviar tambem todos os preços associados
            /** @var Product $entity */
            $this->priceSyncService->pushAllByProduct($entity);
            
            // Envia, remove Entitlements/Features
            $this->pushFeaturesByProduct($entity);

            // Atualiza status local com informações detalhadas
            $entity
                ->markSynced(SyncDirection::PUSH, 'system:stripe:push', $payload)
                ->setUpdatedAt(new \DateTimeImmutable());

            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->info('✅ Produto sincronizado com sucesso', [
                'localId' => $entity->getId(),
                'stripeId' => $entity->getStripeId(),
                'syncHash' => $entity->getLastSyncHash(),
            ]);

            return $entity;

        } catch (\Throwable $e) {
            $entity->setSyncStatus(SyncStatus::FAILED);
            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->error('❌ Erro ao enviar produto para Stripe', [
                'error' => $e->getMessage(),
                'localId' => $entity->getId(),
            ]);

            throw new StripeSyncException(
                'Erro ao sincronizar produto com o Stripe: ' . $e->getMessage(),
                get_class($entity),
                (string) $entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }

    /**
     * Sincroniza (push) Entitlements/Features do produto com o Stripe.
     * @param Product $product
     * @return void
     */
    private function pushFeaturesByProduct(Product $product): void
    {
        // Obter Entitlements locais (Collection)
        $localEntitlements = $product->getEntitlements();
        // Obter Features atuais no Stripe (Array)
        $stripeFeatures = $this->listFeaturesByProductInStripe($product->getStripeId());
        // Comparar
        $comparisonResult = $this->compareEntitlements($localEntitlements, $stripeFeatures);

        $entitlementsToAttach = $comparisonResult['to_attach'];
        $stripeFeaturesToRemove = $comparisonResult['to_remove'];
        
        // Attachar (PUSH) novos entitlements ao produto no Stripe
        if (!empty($entitlementsToAttach)) {
            /** @var Entitlement $entitlement */
            foreach ($entitlementsToAttach as $entitlement) {
                $this->stripeClient->products->createFeature(
                    $product->getStripeId(),
                    ['entitlement_feature' => $entitlement->getStripeId()]
                );
            }
        }

        // Remover (PUSH) features obsoletas do produto no Stripe
        if (!empty($stripeFeaturesToRemove)) {
            /** @var \Stripe\ProductFeature $feature */
            foreach ($stripeFeaturesToRemove as $feature) {
                $this->stripeClient->products->deleteFeature(
                    $product->getStripeId(),
                    $feature->id
                );
            }
        }
    }

    public function listFeaturesByProductInStripe(string $stripeProductId): array
    {
        try {
            $features = $this->stripeClient->products->allFeatures($stripeProductId, ['limit' => 100]);
            return $features->data;
        } catch (\Throwable $e) {
            $this->logger->error('Erro ao listar features do produto no Stripe', [
                'stripeProductId' => $stripeProductId,
                'error' => $e->getMessage(),
            ]);
            return [];
        }
    }

    /**
     * Compara Entitlements locais com Features do Stripe.
     * 
     * @param Collection|Entitlement[] $localEntitlements
     * @param \Stripe\ProductFeature[] $stripeFeatures
     * @return array{to_attach: Entitlement[], to_remove: array[]}
     */
    private function compareEntitlements(
         Collection $localEntitlements, 
        array $stripeFeatures
    ): array {

        // Mapear Entitlements locais por sua lookupKey
        $localMap = [];
        /** @var Entitlement $entitlement */
        foreach ($localEntitlements as $entitlement) {
            $localMap[$entitlement->getLookupKey()] = $entitlement;
        }

        // Mapear Features do Stripe, usando entitlement_feature['lookup_key'] como chave
        $stripeMap = [];
        foreach ($stripeFeatures as $feature) {
            $entitlementFeature = $feature->entitlement_feature ?? null;
            if ($entitlementFeature) {
                $lookupKey = $entitlementFeature->lookup_key ?? null;
                
                if ($lookupKey) {
                    // Usamos o lookup_key para mapear, e guardamos a Feature completa do Stripe
                    $stripeMap[$lookupKey] = $feature;
                }
            }
        }

        $toAttach = [];
        $toRemove = [];

        // --- Comparação LOCAL -> STRIPE (O que precisa ser Adicionado no Stripe) ---
        foreach ($localMap as $lookupKey => $localEntitlement) {
            if (!isset($stripeMap[$lookupKey])) {
                // Entitlement local Não esta associado ao produto no Stripe: PUSH para adicionar.
                $toAttach[] = $localEntitlement;
            } else {
                // Remove do StripeMap para o que sobrar ser o que precisa ser removido
                unset($stripeMap[$lookupKey]);
            }
        }

        // --- Comparação STRIPE -> LOCAL (O que precisa ser Removido do Stripe) ---
        // O que restou no $stripeMap são Features que estão no Stripe, mas NÃO no Local.
        foreach ($stripeMap as $lookupKey => $stripeFeature) {
            // Feature do Stripe NÃO EXISTE localmente: PUSH para remover/arquivar
            $toRemove[] = $stripeFeature;
        }

        return [
            'to_attach' => $toAttach,
            'to_remove' => $toRemove,
        ];
    }

    /**
     * Importa (pull) um produto do Stripe e o reflete localmente.
     */
    public function pull(string $stripeId): StripeSyncableInterface
    {
        try {
            $stripeProduct = $this->stripeClient->products->retrieve($stripeId);
            $product = $this->findOrCreateLocal($stripeProduct);

            $payload = [
                'name' => $stripeProduct->name,
                'description' => $stripeProduct->description,
                'active' => $stripeProduct->active,
                'metadata' => $stripeProduct->metadata?->toArray() ?? [],
                'marketing_features' => $stripeProduct->marketing_features ?? [],
            ];

            $defaultPrice = null;
            // Se vier como objeto ou string
            $defaultPriceId = $stripeProduct->default_price === null ? null : (is_string($stripeProduct->default_price)
                ? $stripeProduct->default_price
                : $stripeProduct->default_price->id);
            if ($defaultPriceId !== null) {
                $defaultPrice = $this->priceSyncService->reflectsLocal($defaultPriceId);
            }

            $product
                ->setName($stripeProduct->name)
                ->setDescription($stripeProduct->description ?? null)
                ->setMetadata($stripeProduct->metadata?->toArray() ?? [])
                ->setMarketingFeatures($stripeProduct->marketing_features ?? [])
                ->setActive($stripeProduct->active)
                ->setStripeId($stripeProduct->id)
                ->markSynced(SyncDirection::PULL, 'system:stripe:pull', $payload)
                ->setDefaultPrice($defaultPrice);

            // Persistir antes de puxar features/preços
            $this->em->persist($product);
            $this->em->flush();

            // Default Price do Stripe → Local
            if ($defaultPriceId) {
                // Importa o Price localmente caso necessário
                $localPrice = $this->priceSyncService->pull($defaultPriceId);

                $product->setDefaultPrice($localPrice);
                $this->em->persist($product);
                $this->em->flush();
            }

            // Sincroniza Features/Entitlements do Stripe → Local
            $this->pullFeaturesByProduct($product);

            $this->em->persist($product);
            $this->em->flush();

            $this->logger->info('⬇️ Produto importado do Stripe', [
                'stripeId' => $stripeId,
                'localId' => $product->getId(),
                'syncHash' => $product->getLastSyncHash(),
            ]);

            return $product;

        } catch (\Throwable $e) {
            throw new StripeSyncException(
                'Erro ao importar produto do Stripe: ' . $e->getMessage(),
                Product::class,
                null,
                $stripeId,
                $e
            );
        }
    }

    /**
     * Sincroniza (pull) Features do produto no Stripe com Entitlements locais.
     * @param Product $product
     * @return void
     */
    private function pullFeaturesByProduct(Product $product): void
    {
        // Obter Entitlements locais atuais
        $localEntitlements = $product->getEntitlements();
        // Obter Features atuais no Stripe (Array)
        $stripeFeatures = $this->listFeaturesByProductInStripe($product->getStripeId());

        // No PULL, queremos:
        // - O que falta localmente (baseado no Stripe) -> to_create_local
        // - O que está a mais localmente (baseado no Stripe) -> to_remove_local
        
        // Features do Stripe que PRECISAM SER CRIADAS localmente (estão no Stripe, mas não em $localMap)
        $featuresToCreateLocal = [];
        // Features locais que PRECISAM SER REMOVIDAS localmente (foram removidas no Stripe)
        $entitlementsToRemoveLocal = [];
        
        // Reconstruir os mapas para facilitar a identificação dos itens ausentes.
        $localMap = [];
        /** @var Entitlement $entitlement */
        foreach ($localEntitlements as $entitlement) {
            $localMap[$entitlement->getLookupKey()] = $entitlement;
        }
        
        // Mapear Features do Stripe, usando entitlement_feature['lookup_key'] como chave
        $stripeMap = [];
        foreach ($stripeFeatures as $feature) {
            $entitlementFeature = $feature->entitlement_feature ?? null;
            if ($entitlementFeature) {
                $lookupKey = $entitlementFeature->lookup_key ?? null;
                if ($lookupKey) {
                    $stripeMap[$lookupKey] = $feature;
                }
            }
        }

        // Identificar o que está no Stripe, mas não localmente (PARA CRIAR LOCALMENTE)
        foreach ($stripeMap as $lookupKey => $stripeFeature) {
            if (!isset($localMap[$lookupKey])) {
                $featuresToCreateLocal[] = $stripeFeature;
            } else {
                // Remove do localMap para identificar o que sobrou (a ser removido)
                unset($localMap[$lookupKey]);
            }
        }

        // Identificar o que está localmente, mas não no Stripe (PARA REMOVER LOCALMENTE)
        // O que restou no $localMap são Entitlements que existem localmente, mas NÃO no Stripe.
        foreach ($localMap as $lookupKey => $localEntitlement) {
            $entitlementsToRemoveLocal[] = $localEntitlement;
        }

        // Lógica de Criação (Features Stripe -> Entitlements Local)
        /** @var \Stripe\ProductFeature $stripeFeature */
        foreach ($featuresToCreateLocal as $stripeFeature) {
            $entitlementFeature = $stripeFeature->entitlement_feature;
            $existingEntitlement = $this->entitlementRepository->findOneBy(['stripeId' => $entitlementFeature->id]);

            if ($existingEntitlement) {
                // Se o Entitlement existe, apenas anexa ao produto
                $product->addEntitlement($existingEntitlement);
            } else {
                $newEntitlement = $this->entitlementSyncService->pull($entitlementFeature->id);
                $product->addEntitlement($newEntitlement);
            }
        }

        // Lógica de Remoção (Entitlements Local não mais existentes no Stripe)
        /** @var Entitlement $entitlement */
        foreach ($entitlementsToRemoveLocal as $entitlement) {
            // Remove apenas a relação do Entitlement com o Produto, não a entidade Entitlement em si.
            $product->removeEntitlement($entitlement);
        }
    }

    private function findOrCreateLocal(\Stripe\Product $stripeProduct): Product
    {
        $repo = $this->em->getRepository(Product::class);
        $existing = $repo->findOneBy(['stripeId' => $stripeProduct->id]);

        if ($existing) {
            return $existing;
        }

        $product = new Product($stripeProduct->name, $stripeProduct->metadata?->toArray() ?? [], $stripeProduct->description ?? null);
        $product->setActive($stripeProduct->active);
        return $product;
    }

    /**
     * Importa todos os produtos do Stripe.
     */
    public function pullAll(): array
    {
        $totalProcessedCount = 0;
        $totalSuccessfulCount = 0;
        $failedAttempts = [];
        $startingAfter = null;

        do {
            $page = $this->stripeClient->products->all(array_filter([
                'limit' => 100,
                'starting_after' => $startingAfter,
            ]));

            foreach ($page->data as $stripeProduct) {
                if ($stripeProduct->metadata == null || !isset($stripeProduct->metadata['profile_type'])) {
                    throw new StripeSyncException(
                        printf("Produto do Stripe ignorado: metadata \"profile_type\" ausente. Valores válidos: %s \n", implode(', ', PlanProfileType::values())),
                        Product::class,
                        null,
                        $stripeProduct->id
                    );
                }

                // Validar profile_type
                $profileType = $stripeProduct->metadata['profile_type'];
                if (PlanProfileType::tryFrom($profileType) === null) {
                    throw new StripeSyncException(
                        'Produto do Stripe ignorado: metadata "profile_type" inválido.',
                        Product::class,
                        null,
                        $stripeProduct->id
                    );
                }

                $totalProcessedCount++;
                try {
                    $this->pull($stripeProduct->id);
                    $totalSuccessfulCount++;
                } catch (StripeSyncException $e) {
                    // Captura exceções esperadas (ex: falha de validação no pull)
                    $this->logger->error("❌ Falha ao sincronizar Produto do Stripe.", [
                        'stripeId' => $stripeProduct->id,
                        'error'    => $e->getMessage(),
                        'trace'    => $e->getPrevious()?->getMessage() ?? 'N/A'
                    ]);
                    $failedAttempts[] = $stripeProduct->id;
                } catch (\Throwable $e) {
                    $failedAttempts[] = $stripeProduct->id;
                    $this->logger->error('Erro ao importar produto do Stripe durante pullAll', [
                        'stripeId' => $stripeProduct->id,
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            $startingAfter = end($page->data)?->id;

        } while ($page->has_more);
        
        return [
            'total_processed' => $totalProcessedCount,
            'total_successful' => $totalSuccessfulCount,
            'failed_ids' => $failedAttempts,
        ];
    }
    
    /**
     * Remove vários produtos no Stripe.
     */
    public function deleteMany(iterable $entities): array
    {
        $results = [];
        foreach ($entities as $entity) {
            try {
                if ($this->delete($entity)) {
                    $results[] = $entity;
                }
            } catch (\Throwable $e) {
                $this->logger->error('Erro ao deletar produto', [
                    'id' => $entity->getId(),
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $results;
    }

    /**
     * Remove o produto correspondente no Stripe.
     */
    public function delete(StripeSyncableInterface $entity): bool
    {
        if (!$entity instanceof Product) {
            throw new \InvalidArgumentException('ProductSyncService aceita apenas instâncias de Product.');
        }

        if (!$entity->getStripeId()) {
            $this->logger->warning('Tentativa de deletar produto sem Stripe ID', [
                'localId' => $entity->getId(),
            ]);
            return false;
        }

        try {
            $this->stripeClient->products->delete($entity->getStripeId());
            $entity
                ->markUnsynced()
                ->setStripeId(null);

            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->info('🗑️ Produto removido do Stripe', [
                'localId' => $entity->getId(),
            ]);

            return true;

        } catch (\Throwable $e) {
            $this->logger->error('Erro ao remover produto no Stripe', [
                'error' => $e->getMessage(),
                'localId' => $entity->getId(),
            ]);

            throw new StripeSyncException(
                'Erro ao remover produto no Stripe: ' . $e->getMessage(),
                get_class($entity),
                (string) $entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }
}
