<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Context;

use App\Provider\CommercialAccountProvider;
use App\Provider\SubscriptionProvider;

class BusinessContext
{
    public const MANAGER = 'manager';
    public const CLIENT = 'client';
    
    public function __construct(
        private readonly CommercialAccountProvider $commercialAccount,
        private readonly SubscriptionProvider $subscription,
    ) {}

    public function getContext(): array
    {
        return [
            'commercial' => [
                'subscription' => $this->subscription->get(),
                'account' => $this->commercialAccount->get(),
                'config' => [
                    'isConfigurationBlocked' => $this->subscription->isConfigurationBlocked(),
                ],
            ],
            'current_workspace_url' => $this->commercialAccount->getWorkspaceUrl()
        ];
    }
}
