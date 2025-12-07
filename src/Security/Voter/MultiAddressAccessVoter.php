<?php

namespace App\Security\Voter;

use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class MultiAddressAccessVoter extends Voter
{
    public const ACCESS = 'MULTI_ADDRESS_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // Verifica se a feature 'multi_address_access' está presente na assinatura.
        return $this->subscriptionProvider->getFeature('multi_address_access') !== null;
    }
}