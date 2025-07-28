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

class StatusUnpaid implements StatusBehaviorInterface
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
        return SubscriptionStatus::UNPAID;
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
            Bootstrap::BG_DANGER,
            Bootstrap::TEXT_WHITE,
            "Não Pago",
        );
    }

    public function getAlert(): Alert
    {
        return new Alert(
            "Pagamento em atraso",
            "Não conseguimos processar seu pagamento. Os recursos do seu plano foram temporariamente suspensos. Atualize seus dados de pagamento.",
            Bootstrap::BG_DANGER,
            Bootstrap::TEXT_WHITE,
        );
    }    

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('user_cards');
        return new Button(
            "Atualizar Cartão",
            $url,
            Bootstrap::BTN_PRIMARY
        );
    }

}