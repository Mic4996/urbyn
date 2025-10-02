<?php

namespace App\Security\Voter;

use App\Enum\FeatureTypes;
use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class PremiumSupportVoter extends Voter
{
    public const ACCESS = 'PREMIUM_SUPPORT_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return $this->subscriptionProvider->getFeature(FeatureTypes::PREMIUM_SUPPORT) !== null;
    }
}
