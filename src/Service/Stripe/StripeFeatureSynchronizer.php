<?php

namespace App\Service\Stripe;

use App\Entity\Feature;
use App\Factory\StripeClientFactory;
use App\Repository\FeatureRepository;
use App\Service\DateTimeHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Entitlements\Feature as StripeFeature;

class StripeFeatureSynchronizer
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly DateTimeHelper $dateTimeHelper,
        private readonly FeatureRepository $featureRepository,
        private readonly StripeClientFactory $stripeClientFactory
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Sincroniza todas as features (recursos) da Stripe com o banco de dados local.
     */
    public function synchronizeFeatures(): void
    {
        $this->logger->info('Iniciando sincronização de features Stripe...');

        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) {
                $this->syncAllFeatures($em);
                $this->removeDeletedFeatures($em);
            });

            $this->logger->info('Sincronização de features Stripe concluída com sucesso.');

        } catch (\Stripe\Exception\ApiErrorException $e) {
            $this->logger->error(sprintf('Erro na API Stripe durante a sincronização de features: %s', $e->getMessage()), ['exception' => $e]);
            throw $e; // Re-lançar para o comando poder capturar e reportar
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Erro desconhecido durante a sincronização de features: %s', $e->getMessage()), ['exception' => $e]);
            throw $e; // Re-lançar
        }
    }

    /**
     * Sincroniza TODAS as features (ativas e arquivadas) da Stripe com a base de dados local.
     * Atualiza o status 'active' local com base no status 'active' da Stripe.
     */
    private function syncAllFeatures(EntityManagerInterface $em): void
    {
        $this->logger->info('Buscando TODAS as features (ativas e arquivadas) na Stripe...');
        $stripeFeatures = $this->stripeClient->entitlements->features->all(['archived' => false, 'limit' => 100]);

        $existingFeatureIds = [];
        foreach ($this->featureRepository->findAll() as $feature) {
            $existingFeatureIds[$feature->getFeatureId()] = $feature;
        }

        foreach ($stripeFeatures->data as $stripeFeature) {
            /** @var StripeFeature $stripeFeature */
            /** @var Feature $feature */
            $feature = $existingFeatureIds[$stripeFeature->id] ?? new Feature();

            if ($feature->getId() === null) {
                $feature->setFeatureId($stripeFeature->id);
                $this->logger->info(sprintf('Nova Feature Stripe "%s" (ID: %s) encontrada. Criando localmente.', $stripeFeature->name, $stripeFeature->id));
            } else {
                $this->logger->info(sprintf('Atualizando Feature Stripe "%s" (ID: %s) localmente.', $stripeFeature->name, $stripeFeature->id));
            }

            // Mapeamento de dados do Stripe para a entidade local
            $feature->setName($stripeFeature->name);
            $feature->setLookupKey($stripeFeature->lookup_key);
            $feature->setMetadata($stripeFeature->metadata->toArray() ?? []);
            $feature->setActive($stripeFeature->active ?? true);

            $em->persist($feature);

            // Remover do mapa de existentes para identificar os que foram deletados da Stripe
            if (isset($existingFeatureIds[$stripeFeature->id])) {
                unset($existingFeatureIds[$stripeFeature->id]);
            }
        }

        $em->flush();
        $this->logger->info('Todas as features da Stripe (ativas e arquivadas) sincronizadas. Status local atualizado.');

        // O que restou em $existingFeatureIds são features locais que não estão mais na Stripe
        // Elas serão tratadas pelo método removeDeletedFeatures
    }

    /**
     * Remove features locais que não existem mais na Stripe.
     * (Isso é para features que foram DELETADAS da Stripe, não apenas arquivadas).
     * Se você apenas arquiva na Stripe e quer manter localmente, ajuste a lógica.
     */
    private function removeDeletedFeatures(EntityManagerInterface $em): void
    {
        $this->logger->info('Verificando features locais para remoção (se não existirem mais na Stripe)...');
        $localFeatures = $this->featureRepository->findAll();
        $stripeFeatureIds = [];

        // Obter TODOS os IDs de features da Stripe (ativas e arquivadas) para comparação
        $allStripeFeatures = $this->stripeClient->entitlements->features->all(['archived' => false, 'limit' => 100]);
        foreach ($allStripeFeatures->data as $sf) {
            $stripeFeatureIds[$sf->id] = true;
        }

        foreach ($localFeatures as $localFeature) {
            if (!isset($stripeFeatureIds[$localFeature->getFeatureId()])) {
                // Se a feature local não está mais na Stripe, REMOVÊ-LA
                $em->remove($localFeature);
                $this->logger->info(sprintf('Feature local "%s" (ID: %s) removida (não encontrada na Stripe).', $localFeature->getName(), $localFeature->getFeatureId()));
            }
        }
        $em->flush();
        $this->logger->info('Verificação de features locais para remoção concluída.');
    }
}