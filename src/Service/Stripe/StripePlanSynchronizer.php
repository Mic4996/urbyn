<?php

namespace App\Service\Stripe;

use App\Entity\Product;
use App\Entity\Price;
use App\Entity\Feature;
use App\Entity\Embedded\RecurringOptions;
use App\Entity\ProductFeature;
use App\Enum\ProductProfileType;
use App\Enum\TaxBehavior;
use App\Enum\RecurringIntervalType;
use App\Enum\UsageType;
use App\Factory\StripeClientFactory;
use App\Repository\FeatureRepository;
use App\Repository\ProductFeatureRepository;
use App\Service\DateTimeHelper;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Stripe\StripeClient;
use Stripe\Exception\ApiErrorException;

class StripePlanSynchronizer
{
    private StripeClient $stripeClient;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger,
        private readonly DateTimeHelper $dateTimeHelper,
        private readonly FeatureRepository $featureRepository,
        private readonly ProductFeatureRepository $productFeatureRepository,
        private readonly StripeClientFactory $stripeClientFactory
    ) {
        $this->stripeClient = $this->stripeClientFactory->create();
    }

    /**
     * Sincroniza todos os produtos e preços ativos da Stripe para o banco de dados local.
     */
    public function synchronizePlans(): void
    {
        $this->logger->info('Iniciando sincronização de planos Stripe...');

        try {
            $this->em->wrapInTransaction(function (EntityManagerInterface $em) {
                $this->syncPrices($em); // Primeiro os preços
                $this->syncProducts($em); // Depois os produtos, que dependem dos preços
            });

            $this->logger->info('Sincronização de planos Stripe concluída com sucesso.');

        } catch (ApiErrorException $e) {
            $this->logger->error(sprintf('Erro na API Stripe durante a sincronização: %s', $e->getMessage()), ['exception' => $e]);
            throw $e; // Re-lançar para o comando poder capturar e reportar
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Erro desconhecido durante a sincronização de planos: %s', $e->getMessage()), ['exception' => $e]);
            throw $e; // Re-lançar
        }
    }

    /**
     * Sincroniza os produtos da Stripe com a base de dados local.
     */
    private function syncProducts(EntityManagerInterface $em): void
    {
        $this->logger->info('Sincronizando produtos Stripe...');
        $stripeProducts = $this->stripeClient->products->all(['limit' => 100, 'active' => true]); // Apenas ativos
        $existingProductIds = $this->getProductIdsInDatabase();

        foreach ($stripeProducts->data as $stripeProduct) {
            /** @var \Stripe\Product $stripeProduct */
            $product = $em->getRepository(Product::class)->findOneBy(["productId" => $stripeProduct->id]);

            if ($product === null) {
                $product = new Product();
                $product->setProductId($stripeProduct->id);
            }

            // Mapeamento de dados do Stripe para a entidade local
            if(isset($stripeProduct->default_price) && $stripeProduct->default_price !== null){
                $priceId = is_string($stripeProduct->default_price) ? $stripeProduct->default_price : $stripeProduct->default_price->id;
                $price = $em->getRepository(Price::class)->findOneBy(["priceId" => $priceId]);
                if($price){
                    $product->setPrice($price);
                }
            }
            $product->setName($stripeProduct->name);
            $product->setDescription($stripeProduct->description ?? null);
            $product->setActive($stripeProduct->active);
            $product->setMetadata($stripeProduct->metadata->toArray());
            $product->setTaxCode($stripeProduct->tax_code ?? null);
            
            $created = property_exists($stripeProduct, 'created') && $stripeProduct->created !== null
                       ? $this->dateTimeHelper->fromTimestamp($stripeProduct->created)
                       : $product->getCreated() ?? new \DateTimeImmutable();

            $updated = property_exists($stripeProduct, 'updated') && $stripeProduct->updated !== null
                       ? $this->dateTimeHelper->fromTimestamp($stripeProduct->updated)
                       : new \DateTimeImmutable();
            
            $product->setCreated($created);
            $product->setUpdated($updated);

            // Mapeamento do ProductProfileType (do metadata)
            $profileTypeValue = $stripeProduct->metadata['profile_type'] ?? null;
            if ($profileTypeValue === null) {
                $this->logger->warning(sprintf('Produto Stripe "%s" (ID: %s) não possui metadata "profile_type".', $stripeProduct->name, $stripeProduct->id));
                throw new \RuntimeException("Product '{$stripeProduct->id}' missing 'profile_type' metadata.");
            } else {
                $product->setProductProfileType(ProductProfileType::tryFrom($profileTypeValue));
            }

            $em->persist($product);

            // --- NOVO: SINCRONIZAR FEATURES ASSOCIADAS A ESTE PRODUTO ---
            $this->syncProductFeatures($product, $stripeProduct->id, $em);
            // --- FIM NOVO ---

            // Remover o ID do produto da lista de IDs existentes para identificar os removidos/inativos
            if (isset($existingProductIds[$stripeProduct->id])) {
                unset($existingProductIds[$stripeProduct->id]);
            }
        }

        // Desativar produtos locais que não estão mais ativos no Stripe
        foreach ($existingProductIds as $id => $productToDeactivate) {
            if ($productToDeactivate->isActive()) { // Apenas se estiver ativo localmente
                $productToDeactivate->setActive(false);
                $em->persist($productToDeactivate);
                $this->logger->info(sprintf('Produto local "%s" (ID: %s) desativado (não encontrado ou inativo no Stripe).', $productToDeactivate->getName(), $productToDeactivate->getProductId()));
            }
        }

        $em->flush(); // Salva as alterações dos produtos
        $this->logger->info('Sincronização de produtos Stripe concluída.');
    }

    /**
     * Sincroniza os preços da Stripe com a base de dados local.
     */
    private function syncPrices(EntityManagerInterface $em): void
    {
        $this->logger->info('Sincronizando preços Stripe...');
        $stripePrices = $this->stripeClient->prices->all(['limit' => 100, 'active' => true]);
        $existingPriceIds = $this->getPriceIdsInDatabase();

        foreach ($stripePrices->data as $stripePrice) {
            /** @var \Stripe\Price $stripePrice */
            $price = $em->getRepository(Price::class)->findOneBy(["priceId" => $stripePrice->id]);

            if ($price === null) {
                $price = new Price();
                $price->setPriceId($stripePrice->id);
            }

            $price->setCurrency($stripePrice->currency);
            $price->setActive(true);
            $price->setUnitAmount($stripePrice->unit_amount);
            $price->setMetadata($stripePrice->metadata->toArray());
            
            $created = property_exists($stripePrice, 'created') && $stripePrice->created !== null
                       ? $this->dateTimeHelper->fromTimestamp($stripePrice->created)
                       : $price->getCreated() ?? new \DateTimeImmutable();

            $updated = property_exists($stripePrice, 'updated') && $stripePrice->updated !== null
                       ? $this->dateTimeHelper->fromTimestamp($stripePrice->updated)
                       : new \DateTimeImmutable();

            $price->setCreated($created);
            $price->setUpdated($updated);

            if ($stripePrice->recurring) {
                $recurringOptions = (new RecurringOptions())
                    ->setIntervalType(RecurringIntervalType::tryFrom($stripePrice->recurring->interval) ?? RecurringIntervalType::MONTH)
                    ->setIntervalCount($stripePrice->recurring->interval_count)
                    ->setTrialPeriodDays($stripePrice->recurring->trial_period_days)
                    ->setUsageType(UsageType::tryFrom($stripePrice->recurring->usage_type) ?? UsageType::LICENSED);
                $price->setRecurring($recurringOptions);
            } else {
                $price->setRecurring(new RecurringOptions());
            }
            
            $price->setTaxBehavior(TaxBehavior::tryFrom($stripePrice->tax_behavior) ?? TaxBehavior::UNSPECIFIED);

            $productId = is_string($stripePrice->product) ? $stripePrice->product : $stripePrice->product->id;
            /** @var Product|null $productEntity */
            $productEntity = $em->getRepository(Product::class)->findOneBy(["productId" => $productId]);
            $price->setProduct($productEntity);

            $em->persist($price);

            if (isset($existingPriceIds[$stripePrice->id])) {
                unset($existingPriceIds[$stripePrice->id]);
            }
        }

        foreach ($existingPriceIds as $id => $priceToDeactivate) {
            if ($priceToDeactivate->isActive()) {
                $priceToDeactivate->setActive(false);
                $em->persist($priceToDeactivate);
                $this->logger->info(sprintf('Preço local "%s" (ID: %s) desativado (não encontrado ou inativo no Stripe).', $priceToDeactivate->getId(), $priceToDeactivate->getId()));
            }
        }

        $em->flush();
        $this->logger->info('Sincronização de preços Stripe concluída.');
    }

    /**
     * Sincroniza as associações de ProductFeature para um Product específico
     * usando a API /v1/products/{product}/features.
     *
     * @param Product $product A entidade Product local.
     * @param string $stripeProductId O ID do produto na Stripe.
     * @param EntityManagerInterface $em O EntityManager.
     */
    private function syncProductFeatures(Product $product, string $stripeProductId, EntityManagerInterface $em): void
    {
        $this->logger->info(sprintf('Sincronizando features associadas para o produto "%s" (ID: %s) via API products/{product}/features...', $product->getName(), $stripeProductId));

        try {
            // Obter as features associadas a este produto na Stripe
            $stripeProductFeatures = $this->stripeClient->products->allFeatures($stripeProductId, ['limit' => 100]);
            
            $requiredFeatureIdsFromStripe = [];
            foreach ($stripeProductFeatures->data as $stripeProductFeature) {
                /** @var \Stripe\ProductFeature $stripeProductFeature */
                if (isset($stripeProductFeature->entitlement_feature)) {
                    $requiredFeatureIdsFromStripe[$stripeProductFeature->entitlement_feature->id] = true;
                } else {
                    $this->logger->warning(sprintf('Stripe ProductFeature para produto "%s" (ID: %s) não possui a propriedade "feature" (ID da Feature).', $product->getName(), $stripeProductId), (array) $stripeProductFeature);
                }
            }

            $this->logger->info('IDs de Features associadas na Stripe coletados: ', array_keys($requiredFeatureIdsFromStripe));

            // Obter as ProductFeatures existentes para este produto localmente
            $existingProductFeatures = $this->productFeatureRepository->findBy(['product' => $product]);
            $existingProductFeatureMap = [];
            foreach ($existingProductFeatures as $pf) {
                $existingProductFeatureMap[$pf->getFeature()->getFeatureId()] = $pf; // Usar featureId da Feature local
            }

            // Adicionar/Atualizar ProductFeatures
            foreach ($requiredFeatureIdsFromStripe as $stripeFeatureId => $dummyValue) {
                /** @var Feature|null $feature */
                $feature = $this->featureRepository->findOneBy(['featureId' => $stripeFeatureId]);
                if ($feature === null) {
                    $this->logger->warning(sprintf(
                        'Feature "%s" (ID Stripe: %s) não encontrada localmente para o produto "%s". Por favor, execute "php bin/console stripe:sync-features" para sincronizar as features globais.',
                        $product->getName(),
                        $stripeFeatureId,
                        $product->getName()
                    ));
                    continue;
                }

                /** @var ProductFeature|null $productFeature */
                $productFeature = $existingProductFeatureMap[$stripeFeatureId] ?? null;

                if ($productFeature === null) {
                    $productFeature = new ProductFeature();
                    $productFeature->setProduct($product);
                    $productFeature->setFeature($feature);
                    $productFeature->setStripeProductFeatureId($stripeFeatureId);
                    $em->persist($productFeature);
                    $this->logger->info(sprintf('Associada nova feature "%s" (ID Stripe: %s) ao produto "%s".', $feature->getName(), $stripeFeatureId, $product->getName()));
                } else {
                    $productFeature->setStripeProductFeatureId($stripeFeatureId);
                    $em->persist($productFeature);
                    unset($existingProductFeatureMap[$stripeFeatureId]);
                }
            }

            // Remover ProductFeatures que não são mais necessárias
            foreach ($existingProductFeatureMap as $productFeatureToRemove) {
                $em->remove($productFeatureToRemove);
                $this->logger->info(sprintf('Removida associação da feature "%s" (ID Stripe: %s) do produto "%s".', $productFeatureToRemove->getFeature()->getName(), $productFeatureToRemove->getFeature()->getFeatureId(), $product->getName()));
            }

            $em->flush();
            $this->logger->info(sprintf('Sincronização de features associadas para o produto "%s" concluída.', $product->getName()));

        } catch (ApiErrorException $e) {
            $this->logger->error(sprintf('Erro na API Stripe durante a sincronização de features associadas para produto "%s": %s', $product->getName(), $e->getMessage()), ['exception' => $e]);
            // Não re-lançar aqui para não parar a sincronização de outros produtos
            // Mas logar o erro é crucial.
        } catch (\Exception $e) {
            $this->logger->error(sprintf('Erro desconhecido durante a sincronização de features associadas para produto "%s": %s', $product->getName(), $e->getMessage()), ['exception' => $e]);
        }
    }

    /**
     * Retorna um array associativo [productId => Product]
     * @return array<int, Product>
     */
    private function getProductIdsInDatabase(): array
    {
        $products = $this->em->getRepository(Product::class)->findAll();
        $ids = [];
        foreach ($products as $product) {
            $ids[$product->getProductId()] = $product;
        }
        return $ids;
    }

    /**
     * Retorna um array associativo [priceId => Price]
     * @return array<int, Price>
     */
    private function getPriceIdsInDatabase(): array
    {
        $prices = $this->em->getRepository(Price::class)->findAll();
        $ids = [];
        foreach ($prices as $price) {
            $ids[$price->getPriceId()] = $price;
        }
        return $ids;
    }

}