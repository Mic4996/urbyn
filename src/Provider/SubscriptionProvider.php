<?php

namespace App\Provider;

use App\Bundles\PaymentBundle\Service\FeatureAccess;
use App\DTO\SubscriptionDto;

class SubscriptionProvider
{
    private ?SubscriptionDto $cache = null;

    public function __construct(
        private readonly UserProvider $userProvider
    ) {}

    public function getDto(): SubscriptionDto
    {
        if ($this->cache === null) {
            $this->cache = new SubscriptionDto($this->userProvider->getSubscription());
        }

        return $this->cache;
    }

    /**
     * Verifica se a assinatura possui recursos.
     * @return bool Verdadeiro se a assinatura possui recursos, falso caso contrário.
     */
    public function hasFeatures(): bool
    {
        return count($this->getDto()->getFeatures()) > 0;
    }

    /**
     * Retorna os recursos associados à assinatura.
     */
    public function getFeatures(): array
    {
        return $this->getDto()->getFeatures();
    }

    /**
     * Retorna um recurso específico associado à assinatura.
     * @param string $featureLookupKey Chave de pesquisa do recurso.
     */
    public function getFeature(string $featureLookupKey): ?array
    {
        foreach ($this->getDto()->getFeatures() as $key => $feature) {
            if ($key === $featureLookupKey) {
                return $feature;
            }
        }
        return null;
    }

    /**
     * Retorna um recurso específico encapsulado em um objeto de acesso, 
     * permitindo o uso de métodos como isEnabled() e getLimit().
     *
     * @param string $featureLookupKey Chave de pesquisa do recurso.
     */
    public function getFeatureAccess(string $featureLookupKey): ?FeatureAccess
    {
        $feature = $this->getFeature($featureLookupKey);
        
        if ($feature === null) {
            return null;
        }
        return new FeatureAccess($feature);
    }
}
