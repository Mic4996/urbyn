<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\Stripe;

use App\Bundles\PaymentBundle\Contract\StripeSyncableInterface;
use App\Bundles\PaymentBundle\Contract\StripeSyncHandlerInterface;
use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\EntitlementType;
use App\Bundles\PaymentBundle\Enum\SyncDirection;
use App\Bundles\PaymentBundle\Enum\SyncStatus;
use App\Bundles\PaymentBundle\Exception\StripeSyncException;
use App\Bundles\PaymentBundle\Factory\StripeClientFactory;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;

class EntitlementSyncService implements StripeSyncHandlerInterface
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly StripeClientFactory $stripeClientFactory,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    public function push(StripeSyncableInterface $entity): StripeSyncableInterface
    {
        if (!$entity instanceof Entitlement) {
            throw new \InvalidArgumentException('EntitlementSyncService aceita apenas instâncias de Entitlement.');
        }

        if (!$entity->isAutoSyncEnabled()) {
            return $entity;
        }

        try {

            $payload = [
                'name'      => $entity->getName(),
                'active'    => $entity->isActive(),
                'metadata'  => array_merge($entity->getMetadata() ?? [], [
                    'type'  => $entity->getType()->value,
                    'value' => json_encode($entity->getValue()),
                ]),
            ];

            $this->logger->info("⬆️ Enviando entitlement ao Stripe", [
                'localId' => $entity->getId(),
                'payload' => $payload,
            ]);

            // CREATE or UPDATE
            if ($entity->getStripeId()) {
                $stripeEnt = $this->stripeClient->entitlements->features->update(
                    $entity->getStripeId(),
                    $payload
                );
            } else {
                // Remover o active do payload para criação, pois o Stripe define como true por padrão
                unset($payload['active']);
                // Adicionar o lookup_key como obrigatório na criação
                $payload['lookup_key'] = $entity->getLookupKey();
                $stripeEnt = $this->stripeClient->entitlements->features->create($payload);
                $entity->setStripeId($stripeEnt->id);
            }

            $entity->setArchived(!$stripeEnt->active);
            $entity->markSynced(SyncDirection::PUSH, 'system:stripe:push', $payload);

            $this->em->persist($entity);
            $this->em->flush();

            $this->logger->info("✅ Entitlement sincronizado (push).", [
                'localId'  => $entity->getId(),
                'stripeId' => $entity->getStripeId(),
            ]);

            return $entity;

        } catch (\Exception $e) {
            $entity->setSyncStatus(SyncStatus::FAILED);
            $this->em->flush();

            $this->logger->error("❌ Erro ao enviar entitlement ao Stripe.", [
                'localId' => $entity->getId(),
                'error'   => $e->getMessage(),
            ]);

            throw new StripeSyncException(
                "Erro ao enviar entitlement ao Stripe: {$e->getMessage()}",
                Entitlement::class,
                (string)$entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }

    public function pull(string $stripeId): StripeSyncableInterface
    {
        try {
            $stripeEnt = $this->stripeClient->entitlements->features->retrieve($stripeId);

            $planEnt = $this->findOrCreateLocal($stripeEnt);

            $payload = [
                'name'        => $stripeEnt->name,
                'active'      => $stripeEnt->active,
                'metadata'    => $stripeEnt->metadata?->toArray() ?? [],
            ];

            $planEnt
                ->setStripeId($stripeEnt->id)
                ->setName($stripeEnt->name)
                ->setDescription(null)
                ->setActive($stripeEnt->active)
                ->setArchived(!$stripeEnt->active)
                ->setLookupKey($stripeEnt->lookup_key)
                ->setType(EntitlementType::from($payload['metadata']['type'] ?? EntitlementType::UNDEFINED->value))
                ->setValue(json_decode($payload['metadata']['value'] ?? 'null', true))
                ->setMetadata($payload['metadata'])
                ->markSynced(SyncDirection::PULL, 'system:stripe:pull', $payload);

            $this->em->persist($planEnt);
            $this->em->flush();

            return $planEnt;

        } catch (\Throwable $e) {
            throw new StripeSyncException(
                "Erro ao importar entitlement do Stripe: {$e->getMessage()}",
                Entitlement::class,
                null,
                $stripeId,
                $e
            );
        }
    }

    /**
     * Local ou novo
     */
    private function findOrCreateLocal(\Stripe\Entitlements\Feature $stripeEnt): Entitlement
    {
        $repo = $this->em->getRepository(Entitlement::class);

        $existing = $repo->findOneBy(['stripeId' => $stripeEnt->id]);
        if ($existing) {
            return $existing;
        }

        // Se o Entitlement foi criado localmente primeiro, ele terá o lookupKey, mas não o stripeId.
        $byCode = $repo->findOneBy(['lookupKey' => $stripeEnt->lookup_key]);
        
        // Verificamos se foi encontrado UMA entidade com esse lookupKey E se ela ainda não está sincronizada.
        if ($byCode && empty($byCode->getStripeId())) {
            $byCode->setStripeId($stripeEnt->id);
            return $byCode; 
        }

        return new Entitlement();
    }

    /**
     * Lista todos os entitlements do Stripe e importa cada um
     */
    public function pullAll(): array
    {
        $totalProcessedCount = 0;
        $totalSuccessfulCount = 0;
        $failedAttempts = [];
        $startingAfter = null;

        do {
            $params = ['limit' => 100, 'active' => true];
            if ($startingAfter !== null) {
                $params['starting_after'] = $startingAfter;
            }
            
            $page = $this->stripeClient->entitlements->features->all($params);
            
            foreach ($page->data as $ent) {
                $totalProcessedCount++; 
                
                try {
                    // Chama o pull
                    $this->pull($ent->id);
                    $totalSuccessfulCount++;
                    
                } catch (StripeSyncException $e) {
                    // Captura a exceção específica do pull e LOGA O ERRO.
                    $this->logger->error("❌ Falha ao sincronizar Entitlement do Stripe.", [
                        'stripeId' => $ent->id,
                        'error'    => $e->getMessage(),
                        'trace'    => $e->getPrevious()?->getMessage() ?? 'N/A'
                    ]);
                    $failedAttempts[] = $ent->id;
                } catch (\Throwable $e) {
                    // Captura qualquer outra exceção inesperada (ex: API Stripe)
                    $this->logger->error("❌ Erro inesperado no Stripe Sync.", [
                        'stripeId' => $ent->id,
                        'error'    => $e->getMessage(),
                    ]);
                    $failedAttempts[] = $ent->id;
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
     * Deleta no Stripe (soft delete)
     */
    public function delete(StripeSyncableInterface $entity): bool
    {
        if (!$entity instanceof Entitlement) {
            throw new \InvalidArgumentException('EntitlementSyncService aceita apenas Entitlement.');
        }

        if (!$entity->getStripeId()) {
            return false;
        }

        try {
            
            $stripeEnt = $this->retrieveAndInactive($entity->getStripeId());

            $entity->setActive(false);
            $entity->markUnsynced();

            $this->em->flush();

            return true;

        } catch (\Throwable $e) {
            throw new StripeSyncException(
                "Erro ao apagar entitlement no Stripe: {$e->getMessage()}",
                Entitlement::class,
                (string)$entity->getId(),
                $entity->getStripeId(),
                $e
            );
        }
    }
    
    private function retrieveAndInactive(string $stripeId): ?\Stripe\Entitlements\Feature
    {
        try {

            $stripeEnt = $this->stripeClient->entitlements->features->retrieve($stripeId);

            // Inativar o entitlement
            $this->stripeClient->entitlements->features->update(
                $stripeId,
                ['active' => false]
            );

            return $stripeEnt;

        } catch (\Throwable $e) {
            $this->logger->error("Erro ao recuperar e inativar entitlement no Stripe.", [
                'stripeId' => $stripeId,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }

    public function retrieveRemote(?string $stripeId): ?\Stripe\Entitlements\Feature
    {
        if (!$stripeId) {
            return null;
        }
        
        try {
            return $this->stripeClient->entitlements->features->retrieve($stripeId);
        } catch (\Throwable $e) {
            $this->logger->error("Erro ao recuperar entitlement do Stripe.", [
                'stripeId' => $stripeId,
                'error'    => $e->getMessage(),
            ]);
            return null;
        }
    }

}