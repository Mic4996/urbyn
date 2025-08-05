<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\DTO\Subscription\SubscriptionDTO;
use App\Enum\FeatureLookupKey;
use App\Service\Subscription\StatusBehaviorRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class BusinessContext
{
    private ?User $user = null;
    private ?CommercialAccount $commercialAccount = null;
    private ?SubscriptionDTO $subscriptionDTO = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly StatusBehaviorRegistry $statusBehaviorRegistry,
        private readonly Security $security,
    ) {
    }

    /**
     * Retorna o perfil comercial do usuário, buscando apenas uma vez por requisição.
     */
    public function getCommercialAccount(): ?CommercialAccount
    {
        if ($this->commercialAccount !== null) {
            return $this->commercialAccount;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        try {
            /** @var CommercialAccount|null $profile */
            $profile = $this->workspaceProfileResolverRegistry->resolveForCurrentUser();
            $this->commercialAccount = $profile;
            return $this->commercialAccount;
        } catch (CommercialAccountNotFoundException $e) {
            return null;
        }
    }

    /**
     * Retorna a assinatura do usuário, buscando apenas uma vez por requisição.
     */
    public function getSubscription(): ?SubscriptionDTO
    {
        if ($this->subscriptionDTO !== null) {
            return $this->subscriptionDTO;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        $this->subscriptionDTO = $this->statusBehaviorRegistry->getSubscription();
        return $this->subscriptionDTO;
    }

    /**
     * Retorna se há recursos de assinatura para exibir.
     */
    public function hasSubscriptionFeatures(): bool
    {
        $subscriptionDTO = $this->getSubscription();
        return $subscriptionDTO !== null && count($subscriptionDTO->getFeatures()) > 0;
    }

    /**
     * Retorna a lista de recursos da assinatura.
     */
    public function getSubscriptionFeatures(): Collection
    {
        $subscriptionDTO = $this->getSubscription();
        return $subscriptionDTO !== null ? $subscriptionDTO->getFeatures() : new ArrayCollection();
    }

    public function isConfigurationBlocked() : bool {
        $subscriptionDTO = $this->getSubscription();
        return $subscriptionDTO !== null ? $this->statusBehaviorRegistry->isConfigurationBlocked() : false;
    }

    /**
     * Retorna o contexto completo do usuário para o AppBusinessBundle.
     */
    public function getContext(): array
    {
        $subscriptionDTO = $this->getSubscription();
        $commercialAccount = $this->getCommercialAccount();

        $hasPluginInstallation = $subscriptionDTO !== null ? $subscriptionDTO->hasFeature(FeatureLookupKey::PLUGIN_STORE) : false;
        $hasPremiumSupport = $subscriptionDTO !== null ? $subscriptionDTO->hasFeature(FeatureLookupKey::PREMIUM_SUPPORT) : false;
        
        return [
            'user_subscription' => $subscriptionDTO,
            'commercial_account' => $commercialAccount,
            'plugins' => [ /* Dados de mock */ ],
            'features_availability' => [
                'plugin_installation' => $hasPluginInstallation,
                'premium_support' => $hasPremiumSupport,
            ],
            "config" => [
                'isConfigurationBlocked' => $this->isConfigurationBlocked()
            ],
            'has_subscription_features' => $this->hasSubscriptionFeatures(),
            'subscription_features' => $this->getSubscriptionFeatures(),
        ];
    }
}
