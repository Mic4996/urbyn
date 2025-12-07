<?php

namespace App\Security\Voter;

use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class StripeConnectGatewayVoter extends Voter
{
    public const ACCESS = 'STRIPE_CONNECT_GATEWAY_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // Verifica se a feature 'stripe_connect_gateway' está presente na assinatura.
        return $this->subscriptionProvider->getFeature('stripe_connect_gateway') !== null;
    }
}