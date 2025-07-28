<?php

namespace App\Service\Subscription\Behavior;

use App\Entity\Product;
use App\Entity\UserSubscription;
use App\Enum\SubscriptionStatus;
use App\Support\UI\Alert;
use App\Support\UI\Badge;
use App\Support\UI\Bootstrap;
use App\Support\UI\Button;
use Symfony\Component\Routing\RouterInterface;

class DefaultStatus implements StatusBehaviorInterface
{
    public function __construct(private RouterInterface $router) {}

    private ?UserSubscription $subscription = null;
    public function setSubscription(UserSubscription $subscription): void
    {
        $this->subscription = $subscription;
    }

    public function getProduct(): ?Product
    {
        return null;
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
            Bootstrap::BG_DARK,
            Bootstrap::TEXT_WHITE,
            "Sem Plano"
        );
    }

    public function getAlert(): Alert
    {
        return new Alert(
            "Conheça nossos planos",
            "Encontre o plano ideal para o seu momento e desbloqueie recursos exclusivos.",
            Bootstrap::BG_WARNING,
            Bootstrap::TEXT_DARK,
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('pricing_table');
        return new Button(
            "Tabela de preços",
            $url,
            Bootstrap::BTN_PRIMARY
        );
    }
}
