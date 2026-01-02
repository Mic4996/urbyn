<?php

namespace App\Provider;

use App\Bundles\PaymentBundle\Entity\Entitlement;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\PaymentBundle\Service\FeatureAccess;
use App\Entity\Subscription;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Bundle\SecurityBundle\Security;

class SubscriptionProvider
{
    private ?Subscription $subscription = null;

    public function __construct(
        private readonly Security $security
    ) {}

    public function getUser(): ?User
    {
        $user = $this->security->getUser();
        return $user instanceof User ? $user : null;
    }

    /**
     * Retorna a assinatura do usuário atual.
     *
     * @return Subscription|null
     */
    public function getSubscription(): ?Subscription
    {
        if ($this->subscription !== null) {
            return $this->subscription;
        }

        $user = $this->getUser();
        if (!$user) {
            return null;
        }
        // Com EAGER, o dado já estará na memória.
        $this->subscription = $user->getSubscription();
        
        return $this->subscription;
    }

    /**
     * Verifica se a assinatura permite o uso do serviço.
     *
     * @return bool
     */
    public function allowsUsage(): bool {
        $subscription = $this->getSubscription();
        return $subscription !== null && in_array(
            $subscription->getSubscriptionStatus(),
            [
                SubscriptionStatus::ACTIVE,
                SubscriptionStatus::TRIALING,
                SubscriptionStatus::PAST_DUE,
            ],
            true
        );
    }
    
    /**
     * Verifica se a configuração está bloqueada com base na assinatura.
     *
     * @return bool
     */
    public function isConfigurationBlocked(): bool
    {
        return !$this->allowsUsage();
    }

    /**
     * Retorna o tipo de perfil associado à assinatura.
     *
     * @return PlanProfileType|null
     */
    public function getProfileType(): ?PlanProfileType
    {
        $profileTypeValue = $this->getSubscription()?->getProduct()?->getMetadataValue('profile_type');
        if ($profileTypeValue === null) {
            return null;
        }
        return PlanProfileType::from($profileTypeValue);
    }

    /**
     * Verifica se a assinatura possui recursos.
     * @return bool Verdadeiro se a assinatura possui recursos, falso caso contrário.
     */
    public function hasFeatures(): bool
    {
        $subscription = $this->getSubscription();
        return $subscription !== null && $subscription->getProduct()->getEntitlements()->count() > 0;
    }   

    /**
     * Retorna os recursos associados à assinatura.
     * @return Collection Coleção de recursos.
     */
    public function getFeatures(): Collection
    {
        $subscription = $this->getSubscription();
        return $subscription !== null ? $subscription->getProduct()->getEntitlements() : new ArrayCollection();
    }

    /**
     * Retorna um recurso específico associado à assinatura.
     * @param string $featureLookupKey Chave de pesquisa do recurso.
     */
    public function getFeature(string $featureLookupKey): ?Entitlement
    {
        $subscription = $this->getSubscription();
        if ($subscription === null) {
            return null;
        }

        foreach ($subscription->getProduct()->getEntitlements() as $entitlement) {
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

        // Cria e retorna o Adapter
        return new FeatureAccess($entitlement);
    }
}
