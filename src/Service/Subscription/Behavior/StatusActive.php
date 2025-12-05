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

class StatusActive implements StatusBehaviorInterface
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
        return SubscriptionStatus::ACTIVE;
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
            TailwindColors::BG_SUCCESS, // Usar TailwindColors
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
            "Ativo"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        return new Alert(
            $product->getName(), // Título do alerta com o nome do produto
            "Gerencie os recursos do seu plano e vá mais longe.",
            TailwindColors::BG_PRIMARY, // Usar TailwindColors (índigo)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('app_user_subscription'); // Ajustado para a rota de assinatura do usuário
        return new Button(
            "Ver Assinatura",
            $url,
            TailwindColors::BTN_SECONDARY_BG, // Usar TailwindColors para background do botão
            TailwindColors::TEXT_DARK // Usar TailwindColors para texto do botão secundário
        );
    }
}