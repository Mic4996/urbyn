<?php

namespace App\Provider;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Service\FeatureAccess;
use App\DTO\SubscriptionDto;
use Doctrine\Common\Collections\Collection;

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
        return $this->getDto()->getEntitlements()->count() > 0;
    }

    /**
     * Retorna os recursos associados à assinatura.
     * @return Collection Coleção de recursos.
     */
    public function getFeatures(): Collection
    {
        return $this->getDto()->getEntitlements();
    }

    /**
     * Retorna um recurso específico associado à assinatura.
     * @param string $featureLookupKey Chave de pesquisa do recurso.
     */
    public function getFeature(string $featureLookupKey): ?Entitlement
    {
        foreach ($this->getDto()->getEntitlements() as $entitlement) {
            if ($entitlement->getLookupKey() === $featureLookupKey) {
                return $entitlement;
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
        $entitlement = $this->getFeature($featureLookupKey);
        
        if ($entitlement === null) {
            return null;
        }
        return new FeatureAccess($entitlement);
    }
}
