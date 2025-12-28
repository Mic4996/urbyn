<?php

namespace App\Security\Voter;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Provider\SubscriptionProvider;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ReceivablesAccessVoter extends Voter
{
    public const ACCESS = 'RECEIVABLES_ACCESS';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
    ) {}

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ACCESS;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        /** * Percorremos todos os cases do Enum Gateway.
         * Se o padrão da feature for 'stripe_gateway' ou 'mercadopago_gateway',
         * ele verificará automaticamente.
         */
        foreach (Gateway::cases() as $gateway) {
            // Ajuste o sufixo conforme o nome técnico da sua feature no banco
            $featureName = $gateway->value . '_gateway';
            
            // Caso especial: se o Stripe usar 'stripe_connect_gateway', podemos tratar:
            if ($gateway === Gateway::STRIPE) {
                $featureName = 'stripe_connect_gateway';
            }

            if ($this->subscriptionProvider->getFeature($featureName) !== null) {
                return true;
            }
        }

        return false;
    }
}