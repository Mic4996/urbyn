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

class StatusPaused implements StatusBehaviorInterface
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
        return SubscriptionStatus::PAUSED;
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
            TailwindColors::BG_WARNING, // Usar TailwindColors (amarelo)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
            "Pausado"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        $productName = $product ? $product->getName() : 'seu plano'; // Fallback
        return new Alert(
            $productName, // Título do alerta com o nome do produto
            "Seu plano está pausado. Alguns recursos podem não estar disponíveis.",
            TailwindColors::BG_WARNING, // Usar TailwindColors (amarelo), como o Bootstrap::BG_WARNING anterior
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('app_user_subscription'); // Rota para ver a assinatura (onde pode haver opção de retomar)
        return new Button(
            "Ver Assinatura",
            $url,
            TailwindColors::BTN_SECONDARY_BG, // Usar TailwindColors para background do botão secundário
            TailwindColors::TEXT_DARK // Usar TailwindColors para texto do botão secundário
        );
    }
}