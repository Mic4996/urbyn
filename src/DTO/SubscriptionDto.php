<?php

namespace App\DTO;

use App\Entity\Subscription;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Enum\SubscriptionStatus;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;

class SubscriptionDto
{
    public function __construct(
        private readonly ?Subscription $subscription
    ) {}

    public function isValid(): bool
    {
        return $this->subscription !== null && in_array(
            $this->subscription->getSubscriptionStatus(),
            [SubscriptionStatus::ACTIVE, SubscriptionStatus::TRIALING, SubscriptionStatus::PAST_DUE],
            true
        );
    }

    public function getType(): ?PlanProfileType
    {
        $value = $this->subscription?->getType();
        return $value ? PlanProfileType::from($value) : null;
    }

    public function getEntitlements(): Collection
    {
        return $this->subscription?->getProduct()?->getEntitlements() ?? new ArrayCollection();
    }
    
    public function getEntity(): ?Subscription
    {
        return $this->subscription;
    }
}