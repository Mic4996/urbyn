<?php

namespace App\Service\Subscription\Behavior;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Support\UI\Alert;
use App\Support\UI\Badge;
use App\Support\UI\Button;
use App\Support\UI\TailwindColors;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\RouterInterface;

#[AutoconfigureTag('app.subscription_status_behavior')]
class DefaultStatus implements StatusBehaviorInterface
{
    public function __construct(private RouterInterface $router) {}

    private ?Subscription $subscription = null;
    public function setSubscription(Subscription $subscription): void
    {
        $this->subscription = $subscription;
    }

    public function getHandledStatus(): SubscriptionStatus
    {
        return SubscriptionStatus::NONE;
    }

    public function isSubscriber(): bool 
    {
        return false;
    }

    public function shouldShowPricingTable(): bool 
    {
        return true;
    }

    public function getStatusBadge(): Badge
    {
        return new Badge(
            TailwindColors::BG_SECONDARY, // Cinza para "sem plano"
            TailwindColors::TEXT_DARK, // Texto escuro
            "Sem Plano"
        );
    }

    public function getAlert(): Alert
    {
        return new Alert(
            "Conheça nossos planos",
            "Encontre o plano ideal para o seu momento e desbloqueie recursos exclusivos.",
            TailwindColors::BG_INFO, // Azul claro para informação/sugestão
            TailwindColors::TEXT_DARK, // Texto escuro
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('pricing_table'); // Rota para a tabela de preços
        return new Button(
            "Tabela de preços",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Botão primário
            TailwindColors::TEXT_WHITE
        );
    }
}
