<?php

namespace App\Security\Voter;

use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class SubscriptionFeatureVoter extends Voter
{
    public const HAS_FEATURES = 'SUBSCRIPTION_HAS_FEATURES';
    public const FEATURE_ACCESS = 'FEATURE_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::HAS_FEATURES, self::FEATURE_ACCESS]);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        // Apenas verificar se o plano possui QUALQUER recurso
        if ($attribute === self::HAS_FEATURES) {
            return $this->subscriptionProvider->hasFeatures();
        }

        // Verificar um recurso específico (passado via subject)
        if ($attribute === self::FEATURE_ACCESS) {
            if (!is_string($subject)) {
                return false;
            }
            return $this->subscriptionProvider->getFeature($subject) !== null;
        }

        return false;
    }
}