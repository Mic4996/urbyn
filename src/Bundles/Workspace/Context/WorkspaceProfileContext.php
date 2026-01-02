<?php

namespace App\Bundles\Workspace\Context;

use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;

class WorkspaceProfileContext
{
    private ?array $cachedContext = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    public function getContext(): array
    {
        if ($this->cachedContext !== null) {
            return $this->cachedContext;
        }

        $profile = $this->workspaceProfileProvider->getProfile();

        $this->cachedContext = [
            'workspace' => [
                'url' => $this->workspaceProfileProvider->getWorkspaceUrl(),
                'profile' => $profile,
                'subscription' => [
                    'product_type' => $this->subscriptionProvider->getProfileType()?->value,
                    'is_active' => $this->subscriptionProvider->allowsUsage(),
                    'is_blocked' => $this->subscriptionProvider->isConfigurationBlocked(),
                ],
            ],
        ];

        return $this->cachedContext;
    }
}
