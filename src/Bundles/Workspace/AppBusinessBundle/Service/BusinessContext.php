<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Service;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Exception\CommercialAccountNotFoundException;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\DTO\Subscription\SubscriptionDTO;
use App\Entity\Feature;
use App\Service\Subscription\StatusBehaviorRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use App\Enum\FeatureTypes;
use App\Service\Subscription\SubscriptionFeatureChecker;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

/**
 * @deprecated use {@see \App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext} instead.
 */
class BusinessContext
{
    //private ?User $user = null;
    private ?CommercialAccount $commercialAccount = null;
    private ?SubscriptionDTO $subscriptionDTO = null;

   /*  private const FEATURES_TO_CHECK = [
        'plugin-store',
        'premium-support',
        'additional_address_1',
        'additional_address_2',
    ]; */

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly StatusBehaviorRegistry $statusBehaviorRegistry,
        private readonly SubscriptionFeatureChecker $featureChecker,
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly Security $security,
    ) {
    }

    public function getCommercialAccountByHandle(string $handle): ?CommercialAccount
    {
        return $this->commercialAccountRepository->findByHandle($handle);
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

    public function getFeature(FeatureTypes|string $featureLookupKey): ?Feature {
        if (!is_string($featureLookupKey)){
            $featureLookupKey = $featureLookupKey->value;
        }
        $subscription = $this->getSubscription();
        if (!$subscription) {
            return null;
        }

        return $this->featureChecker->getFeature($subscription->getProduct(), $featureLookupKey);
    }

    public function getAdditionalAddressLimit(): int
    {
        // Procura na coleção de ProductFeatures pela feature de endereço adicional.
        $additionalAddressProductFeature = $this->getSubscriptionFeatures()->findFirst(function ($key, $productFeature) {
            // Verifica se a ProductFeature tem uma Feature associada
            // e se a lookupKey dessa Feature começa com 'additional_address_'.
            return str_starts_with($productFeature->getFeature()?->getLookupKey() ?? '', 'additional_address_');
        });

        // Se a ProductFeature foi encontrada, pega a Feature aninhada.
        $additionalAddressFeature = $additionalAddressProductFeature?->getFeature();

        // Retorna o 'limit' dos metadados da Feature, ou 0 se não existir.
        return $additionalAddressFeature?->getAttribute('limit') ?? 0;
    }
    
    /**
     * Retorna o contexto completo do usuário para o AppBusinessBundle.
     */
    public function getContext(): array
    {
        $subscriptionDTO = $this->getSubscription();
        $commercialAccount = $this->getCommercialAccount();

        return [
            'commercial' => [
                'subscription' => $subscriptionDTO,
                'account' => $commercialAccount,
                "config" => [
                    'isConfigurationBlocked' => $this->isConfigurationBlocked()
                ],
            ]
        ];
    }
}