<?php

namespace App\Service\Subscription;

use App\Entity\UserSubscription;
use App\Enum\FeatureLookupKey;

class SubscriptionFeatureChecker
{
    /**
     * Verifica se uma dada assinatura inclui um recurso específico pela sua chave de lookup.
     *
     * @param UserSubscription $subscription A assinatura do usuário.
     * @param FeatureLookupKey|string $featureLookupKey A chave de lookup do recurso a ser verificado.
     * @return bool Verdadeiro se a assinatura possui o recurso e ele está ativo, falso caso contrário.
     */
    public function hasFeature(UserSubscription $subscription, FeatureLookupKey|string $featureLookupKey): bool
    {
        $targetLookupKey = $featureLookupKey instanceof FeatureLookupKey ? $featureLookupKey->value : $featureLookupKey;

        // Obtém o produto associado à assinatura
        $product = $subscription->getProduct();

        if (!$product) {
            return false; // Nenhum produto associado, então nenhum recurso
        }

        // Itera sobre os recursos do produto (entidades ProductFeature)
        foreach ($product->getProductFeatures() as $productFeature) {
            $feature = $productFeature->getFeature();
            // Verifica se a feature existe, está ativa e tem a lookup_key desejada
            if ($feature && $feature->isActive() && $feature->getLookupKey() === $targetLookupKey) {
                return true; // Recurso ativo encontrado
            }
        }

        return false;
    }

    /**
     * Verifica se uma dada assinatura inclui pelo menos um dos recursos especificados.
     *
     * @param UserSubscription $subscription A assinatura do usuário.
     * @param array<FeatureLookupKey|string> $featureLookupKeys Um array de chaves de lookup a serem verificadas.
     * @return bool Verdadeiro se a assinatura possui pelo menos um dos recursos ativos, falso caso contrário.
     */
    public function hasAnyFeature(UserSubscription $subscription, array $featureLookupKeys): bool
    {
        foreach ($featureLookupKeys as $lookupKey) {
            if ($this->hasFeature($subscription, $lookupKey)) {
                return true;
            }
        }
        return false;
    }
}