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

class StatusCanceled implements StatusBehaviorInterface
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
        return SubscriptionStatus::CANCELED;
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
        if ($this->subscription && $this->subscription->isTrial()) {
            return new Badge(
                Bootstrap::BG_WARNING,
                Bootstrap::TEXT_WHITE,
                "Cancelada (período de teste)"
            );
        }
    
        return new Badge(
            Bootstrap::BG_DANGER,
            Bootstrap::TEXT_WHITE,
            "Cancelada"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        return new Alert(
            "Assinatura cancelada",
            "Sua assinatura em {$product->getName()} foi cancelada. Você não será mais cobrado e não terá acesso aos recursos do plano.",
            Bootstrap::BG_SECONDARY,
            Bootstrap::TEXT_WHITE,
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('pricing_table');
        return new Button(
            "Ver planos",
            $url,
            Bootstrap::BTN_PRIMARY
        );
    }
}
