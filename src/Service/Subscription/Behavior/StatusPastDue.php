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

class StatusPastDue implements StatusBehaviorInterface
{
    public function __construct(private RouterInterface $router) {}

    private ?UserSubscription $subscription = null;
    public function setSubscription(UserSubscription $subscription): void
    {
        $this->subscription = $subscription;
    }

    public function getProduct(): ?Product
    {
        return $this->subscription?->getProduct();
    }

    public function getHandledStatus(): SubscriptionStatus
    {
        return SubscriptionStatus::PAST_DUE;
    }

    public function isSubscriber(): bool 
    {
        return true;
    }

    public function shouldShowPricingTable(): bool 
    {
        return false;
    }

    public function getStatusBadge(): Badge
    {
        return new Badge(
            Bootstrap::BG_WARNING,
            Bootstrap::TEXT_WHITE,
            "Atrasado"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        return new Alert(
            $product->getName(),
            "Seu plano está atrasado. Atualize seu pagamento para continuar aproveitando os recursos.",
            Bootstrap::BG_PRIMARY,
            Bootstrap::TEXT_WHITE,
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('user_cards');
        return new Button(
            "Atualizar Pagamento",
            $url,
            Bootstrap::BTN_PRIMARY
        );
    }
}