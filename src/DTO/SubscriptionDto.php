<?php

namespace App\DTO;

use App\Entity\Subscription;
use App\Enum\ProfileType;
use App\Enum\SubscriptionStatus;

class SubscriptionDto
{
    public function __construct(
        private readonly ?Subscription $subscription
    ) {}

    public function isValid(): bool
    {
        return $this->subscription !== null && in_array(
            $this->subscription->getStatus(),
            [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIALING, SubscriptionStatus::PAST_DUE],
            true
        );
    }

    public function getProfileType(): ?ProfileType
    {
        return $this->subscription?->getProfileType();
    }

    public function getFeatures(): ?array
    {
        return $this->subscription?->getFeatures();
    }
    
    public function getEntity(): ?Subscription
    {
        return $this->subscription;
    }
}