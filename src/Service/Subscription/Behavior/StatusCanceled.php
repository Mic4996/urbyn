<?php

namespace App\Service\Subscription\Behavior;

use App\Bundles\PaymentBundle\Entity\Product;
use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Support\UI\Alert;
use App\Support\UI\Badge;
use App\Support\UI\Button;
use App\Support\UI\TailwindColors;
use Symfony\Component\Routing\RouterInterface;

class StatusCanceled implements StatusBehaviorInterface
{
    public function __construct(private RouterInterface $router) {}

    private ?Subscription $subscription = null;
    public function setSubscription(Subscription $subscription): void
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
        if ($this->subscription && $this->subscription->getSubscriptionStatus()->isTrial()) {
            return new Badge(
                TailwindColors::BG_WARNING, // Usar TailwindColors (amarelo)
                TailwindColors::TEXT_WHITE, // Usar TailwindColors
                "Cancelada (período de teste)"
            );
        }
    
        return new Badge(
            TailwindColors::BG_DANGER, // Usar TailwindColors (vermelho)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
            "Cancelada"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        return new Alert(
            "Assinatura cancelada",
            "Sua assinatura em {$product->getName()} foi cancelada. Você não será mais cobrado e não terá acesso aos recursos do plano.",
            TailwindColors::BG_SECONDARY, // Usar TailwindColors (cinza)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('pricing_table'); // Rota para a tabela de preços
        return new Button(
            "Ver planos",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Usar TailwindColors para background do botão
            TailwindColors::TEXT_WHITE // Usar TailwindColors para texto do botão
        );
    }
}
