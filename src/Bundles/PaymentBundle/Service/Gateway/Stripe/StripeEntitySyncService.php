<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Entity\Price;
use App\Bundles\PaymentBundle\Entity\Product;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Exception\StripeSyncException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Serviço central responsável por sincronizar entidades locais com o Stripe.
 *
 * Ele identifica o tipo da entidade, delega ao sync service correto
 * (ex: ProductSyncService, PriceSyncService, etc.).
 */
class StripeEntitySyncService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ProductSyncService $productSync,
        private readonly PriceSyncService $priceSync,
        private readonly EntitlementSyncService $entitlementSync,
        private readonly LoggerInterface $logger
    ) {}

    // Pull All (todos)
    public function pullAll(string $entityType): array
    {
        try {
            $this->logger->info('⬇️ Iniciando PULL ALL do Stripe', [
                'entityType' => $entityType,
            ]);

            return match ($entityType) {
                Product::class => $this->productSync->pullAll(),
                Price::class => $this->priceSync->pullAll(),
                Entitlement::class => $this->entitlementSync->pullAll(),
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para pull all.', $entityType)
                ),
            };
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erro ao importar todas as entidades do Stripe', [
                'entityType' => $entityType,
                'error' => $e->getMessage(),
            ]);
            throw new StripeSyncException('Erro ao importar todas as entidades do Stripe: ' . $e->getMessage(), previous: $e);
        }
    }

    // Push All (todos)
    public function pushAll(string $entityType): array
    {
        try {
            $this->logger->info('🚀 Iniciando PUSH ALL para Stripe', [
                'entityType' => $entityType,
            ]);

            $repository = $this->em->getRepository($entityType);
            $entities = $repository->findAll();
            if (!is_iterable($entities)) {
                throw new StripeSyncException(
                    sprintf('Repositório para "%s" não retornou uma coleção iterável.', $entityType)
                );
            }

            return $this->pushMany($entities);
            
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erro ao enviar todas as entidades para Stripe', [
                'entityType' => $entityType,
                'error' => $e->getMessage(),
            ]);
            throw new StripeSyncException('Erro ao enviar todas as entidades para Stripe: ' . $e->getMessage(), previous: $e);
        }
    }

    // ---------------------------------------------------------
    // PULL (importa entidade do Stripe)
    // ---------------------------------------------------------
    public function pull(string $entityType, string $stripeId): StripeSyncableInterface
    {
        try {
            $this->logger->info('⬇️ Iniciando PULL do Stripe', [
                'entityType' => $entityType,
                'stripeId' => $stripeId,
            ]);

            return match ($entityType) {
                Product::class => $this->productSync->pull($stripeId),
                Price::class => $this->priceSync->pull($stripeId),
                Entitlement::class => $this->entitlementSync->pull($stripeId),
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para pull.', $entityType)
                ),
            };
        } catch (\Throwable $e) {
            $this->logger->error('❌ Erro ao importar entidade do Stripe', [
                'type' => $entityType,
                'stripeId' => $stripeId,
                'error' => $e->getMessage(),
            ]);
            throw new StripeSyncException('Erro ao importar entidade do Stripe: ' . $e->getMessage(), previous: $e);
        }
    }

    // ---------------------------------------------------------
    // PUSH (envia entidade local para o Stripe)
    // ---------------------------------------------------------
    public function push(StripeSyncableInterface $entity): StripeSyncableInterface
    {
        try {
            if (!$entity->needsSync()) {
                $this->logger->info('⚪ Entidade não requer sincronização', [
                    'class' => get_class($entity),
                    'id' => $entity->getId(),
                    'stripeId' => $entity->getStripeId(),
                    'status' => $entity->getSyncStatus(),
                ]);
                return $entity;
            }

            $this->logger->info('🚀 Iniciando PUSH para Stripe', [
                'entityClass' => get_class($entity),
                'stripeId' => $entity->getStripeId(),
            ]);

            // Logar instacia da entidade antes do push
            $this->logger->info('Entidade antes do push', [
                'class' => get_class($entity),
                'id' => $entity->getId(),
                'stripeId' => $entity->getStripeId(),
                'status' => $entity->getSyncStatus(),
            ]);

            /* $syncedEntity = match ($entity) {
                Product::class => $this->productSync->push($entity),
                Price::class => $this->priceSync->push($entity),
                Entitlement::class => $this->entitlementSync->push($entity),
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para push.', get_class($entity))
                ),
            }; */
            $syncedEntity = match (get_class($entity)) { 
                Product::class => $this->productSync->push($entity),
                Price::class => $this->priceSync->push($entity),
                Entitlement::class => $this->entitlementSync->push($entity),
                
                // O default agora usa get_class($entity) corretamente no throw
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para push.', get_class($entity))
                ),
            };

            $this->logger->info('✅ PUSH concluído com sucesso', [
                'entityClass' => get_class($entity),
                'stripeId' => $syncedEntity->getStripeId(),
                'direction' => SyncDirection::PUSH->value,
                'hash' => $syncedEntity->getLastSyncHash(),
            ]);

            return $syncedEntity;

        } catch (\Throwable $e) {
            $this->handleError($entity, $e, 'push');
            throw new StripeSyncException('Erro ao enviar entidade para Stripe: ' . $e->getMessage(), previous: $e);
        }
    }

    // ---------------------------------------------------------
    // DELETE (remove entidade no Stripe)
    // ---------------------------------------------------------
    public function delete(StripeSyncableInterface $entity): bool
    {
        try {
            $this->logger->info('🗑️ Iniciando remoção de entidade no Stripe', [
                'class' => get_class($entity),
                'stripeId' => $entity->getStripeId(),
            ]);

/*             return match ($entity) {
                Product::class => $this->productSync->delete($entity),
                Price::class => $this->priceSync->delete($entity),
                Entitlement::class => $this->entitlementSync->delete($entity),
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para delete.', get_class($entity))
                ),
            }; */

            return match (get_class($entity)) { 
                Product::class => $this->productSync->delete($entity),
                Price::class => $this->priceSync->delete($entity),
                Entitlement::class => $this->entitlementSync->delete($entity),
                default => throw new StripeSyncException(
                    sprintf('Tipo de entidade "%s" não suportado para delete.', get_class($entity))
                ),
            };
        } catch (\Throwable $e) {
            $this->handleError($entity, $e, 'delete');
            throw new StripeSyncException('Erro ao remover entidade no Stripe: ' . $e->getMessage(), previous: $e);
        }
    }

    // ---------------------------------------------------------
    // PUSH MANY (lotes)
    // ---------------------------------------------------------
    public function pushMany(iterable $entities): array
    {
        $results = [];
        foreach ($entities as $entity) {
            try {
                $results[] = $this->push($entity);
            } catch (StripeSyncException $e) {
                $this->logger->warning('Falha ao enviar entidade em lote', [
                    'entity' => get_class($entity),
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $results;
    }

    // ---------------------------------------------------------
    // PULL MANY (lotes)
    // ---------------------------------------------------------
    public function pullMany(string $entityType, array $stripeIds): array
    {
        $results = [];
        foreach ($stripeIds as $id) {
            try {
                $results[] = $this->pull($entityType, $id);
            } catch (StripeSyncException $e) {
                $this->logger->warning('Falha ao importar entidade em lote', [
                    'entityType' => $entityType,
                    'stripeId' => $id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $results;
    }

    // ---------------------------------------------------------
    // DELETE MANY (lotes)  
    // ---------------------------------------------------------
    public function deleteMany(iterable $entities): array
    {
        $results = [];
        foreach ($entities as $entity) {
            try {
                if ($this->delete($entity)) {
                    $results[] = $entity;
                }
            } catch (StripeSyncException $e) {
                $this->logger->warning('Falha ao deletar entidade em lote', [
                    'entity' => get_class($entity),
                    'error' => $e->getMessage(),
                ]);
            }
        }
        return $results;
    }

    // ---------------------------------------------------------
    // UTILITÁRIO INTERNO
    // ---------------------------------------------------------
    private function handleError(StripeSyncableInterface $entity, \Throwable $e, string $action): void
    {
        $entity->setSyncStatus(SyncStatus::FAILED);
        $this->em->persist($entity);
        $this->em->flush();

        $this->logger->error(sprintf('❌ Falha ao executar "%s" para entidade', $action), [
            'entityClass' => get_class($entity),
            'id' => $entity->getId(),
            'error' => $e->getMessage(),
        ]);
    }
}
