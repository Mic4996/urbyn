<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Twig\Extension;

use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Enum\FeatureLookupKey;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class AppBusinessExtension extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly BusinessContext $businessContext
    ) {
    }

    /**
     * Define as variáveis globais que estarão disponíveis em todos os templates Twig.
     */
    public function getGlobals(): array
    {
        // O BusinessContext já tem a lógica de cache e verificação.
        $subscriptionDTO = $this->businessContext->getSubscription();
        $commercialAccount = $this->businessContext->getCommercialAccount();
        $isConfigurationBlocked = $subscriptionDTO ? $this->businessContext->isConfigurationBlocked() : false;

        $hasSubscriptionFeatures = $this->businessContext->hasSubscriptionFeatures();
        $subscriptionFeatures = $this->businessContext->getSubscriptionFeatures();

        $hasPluginInstallation = $subscriptionDTO !== null ? $subscriptionDTO->hasFeature(FeatureLookupKey::PLUGIN_STORE) : false;
        $hasPremiumSupport = $subscriptionDTO !== null ? $subscriptionDTO->hasFeature(FeatureLookupKey::PREMIUM_SUPPORT) : false;
        
        return [
            'user_subscription' => $subscriptionDTO,
            'commercial_account' => $commercialAccount,
            'plugins' => [ /* Dados de mock para os plugins */ ],
            'features_availability' => [
                'plugin_installation' => $hasPluginInstallation,
                'premium_support' => $hasPremiumSupport,
            ],
            "business_context" => [
                "config" => [
                    'isConfigurationBlocked' => $isConfigurationBlocked
                ],
            ],
            'has_subscription_features' => $hasSubscriptionFeatures,
            'subscription_features' => $subscriptionFeatures,
        ];
    }
}
