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
        $profile = $this->workspaceProfileProvider->getProfile();

        return [
            'workspace' => [
                'url' => $this->workspaceProfileProvider->getWorkspaceUrl(),
                'profile' => $profile,
                'subscription' => [
                    'product_type' => $this->subscriptionProvider->getProfileType()?->value,
                    'is_active' =>  $this->subscriptionProvider->allowsUsage(),
                    'is_blocked' => $this->subscriptionProvider->isConfigurationBlocked(),
                ],
            ],
        ];
    }

}
