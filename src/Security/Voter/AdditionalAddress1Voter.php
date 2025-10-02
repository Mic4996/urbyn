<?php

namespace App\Security\Voter;

use App\Enum\FeatureTypes;
use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class AdditionalAddress1Voter extends Voter
{
    public const ACCESS = 'ADDITIONAL_ADDRESS_1_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        return $this->subscriptionProvider->getFeature(FeatureTypes::ADDITIONAL_ADDRESS_1) !== null;
    }
}
