<?php

namespace App\Bundles\Core\Context\Workspace;

use App\Provider\SubscriptionProvider;
use App\Provider\WorkspaceProfileProvider;

class ProfileContext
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
        
        $this->cachedContext = [
            'workspace' => [
                'url' => $this->workspaceProfileProvider->getUrl(),
                'profile' => $this->workspaceProfileProvider->getProfile(),
                'subscription' => [
                    'is_valid' => $this->subscriptionProvider->getDto()->isValid(),
                ],
            ],
        ];

        return $this->cachedContext;
    }
}
