<?php

namespace App\Bundles\Workspace\Context;

use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;

class WorkspaceProfileContext
{
    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    /**
     * Retorna o contexto atual do workspace.
     */
    public function getContext(): array
    {
        $subscription = $this->subscriptionProvider->get();
        $profile = $this->workspaceProfileProvider->getProfile();

        return [
            'workspace' => [
                'url' => $this->workspaceProfileProvider->getWorkspaceUrl(),
                'profile' => $profile,
                'subscription' => [
                    'product_type' => $subscription?->getProductType()?->value,
                    'is_active' => $subscription !== null && $this->subscriptionProvider->allowsUsage(),
                    'is_blocked' => $this->subscriptionProvider->isConfigurationBlocked(),
                ],
            ],
        ];
    }

}
