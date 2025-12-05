<?php

namespace App\Service\Subscription;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Entity\Product;
use App\Entity\Subscription;

class SubscriptionFeatureChecker
{
    /**
     * Verifica se uma dada assinatura inclui um recurso específico pela sua chave de lookup.
     *
     * @param Subscription $subscription A assinatura do usuário.
     * @param string $featureLookupKey A chave de lookup do recurso a ser verificado.
     * @return bool Verdadeiro se a assinatura possui o recurso e ele está ativo, falso caso contrário.
     */
    public function hasFeature(Subscription $subscription, string $featureLookupKey): bool
    {

        // Obtém o produto associado à assinatura
        $product = $subscription->getProduct();

        if (!$product) {
            return false; // Nenhum produto associado, então nenhum recurso
        }

        // Itera sobre os recursos do produto
        foreach ($product->getEntitlements() as $entitlement) {
            // Verifica se a feature existe, está ativa e tem a lookup_key desejada
            if ($entitlement && $entitlement->isActive() && $entitlement->getLookupKey() === $featureLookupKey) {
                return true; // Recurso ativo encontrado
            }
        }

        return false;
    }

    public function getFeature(Product $product, string $featureLookupKey): ?Entitlement
    {
        foreach ($product->getEntitlements() as $entitlement) {
            if ($entitlement && $entitlement->isActive() && $entitlement->getLookupKey() === $featureLookupKey) {
                return $entitlement; // Recurso ativo encontrado
            }
        }
        return null; // Nenhum recurso encontrado
    }

    /**
     * Verifica se uma dada assinatura inclui pelo menos um dos recursos especificados.
     *
     * @param Subscription $subscription A assinatura do usuário.
     * @param array<string> $featureLookupKeys Um array de chaves de lookup a serem verificadas.
     * @return bool Verdadeiro se a assinatura possui pelo menos um dos recursos ativos, falso caso contrário.
     */
    public function hasAnyFeature(Subscription $subscription, array $featureLookupKeys): bool
    {
        foreach ($featureLookupKeys as $lookupKey) {
            if ($this->hasFeature($subscription, $lookupKey)) {
                return true;
            }
        }
        return false;
    }
}