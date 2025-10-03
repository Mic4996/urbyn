<?php

namespace App\Provider;

use App\DTO\Subscription\SubscriptionDTO;
use App\Service\Subscription\StatusBehaviorRegistry;
use App\Service\Subscription\SubscriptionFeatureChecker;
use App\Entity\Feature;
use App\Enum\FeatureTypes;
use App\Enum\ProductProfileType;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Symfony\Bundle\SecurityBundle\Security;

class SubscriptionProvider
{
    private ?SubscriptionDTO $subscription = null;

    public function __construct(
        private readonly StatusBehaviorRegistry $statusBehaviorRegistry,
        private readonly SubscriptionFeatureChecker $featureChecker,
        private readonly Security $security,
    ) {}

    public function get(): ?SubscriptionDTO
    {
        if ($this->subscription !== null) {
            return $this->subscription;
        }

        $user = $this->security->getUser();
        if (!$user) {
            return null;
        }

        $this->subscription = $this->statusBehaviorRegistry->getSubscription();
        return $this->subscription;
    }

    public function hasFeatures(): bool
    {
        return $this->get() !== null && count($this->get()->getFeatures()) > 0;
    }

    public function getFeatures(): Collection
    {
        return $this->get()?->getFeatures() ?? new ArrayCollection();
    }

    public function isConfigurationBlocked(): bool
    {
        return $this->get() !== null && $this->statusBehaviorRegistry->isConfigurationBlocked();
    }

    public function allowsUsage(): bool
    {
        return $this->get() !== null && $this->statusBehaviorRegistry->allowsUsage();
    }

    public function getProductProfileType(): ?ProductProfileType
    {
       return $this->get() === null ? null : $this->statusBehaviorRegistry->getProductProfileType();
    }
    
    public function getFeature(FeatureTypes|string $featureLookupKey): ?Feature
    {
        $lookup = is_string($featureLookupKey) ? $featureLookupKey : $featureLookupKey->value;
        $subscription = $this->get();
        if (!$subscription) {
            return null;
        }
        return $this->featureChecker->getFeature($subscription->getProduct(), $lookup);
    }

    public function getAdditionalAddressLimit(): int
    {
        $feature = $this->getFeatures()->findFirst(fn ($k, $pf) =>
            str_starts_with($pf->getFeature()?->getLookupKey() ?? '', 'additional_address_')
        )?->getFeature();

        return $feature?->getAttribute('limit') ?? 0;
    }
}
