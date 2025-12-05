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

class StatusPastDue implements StatusBehaviorInterface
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
            TailwindColors::BG_WARNING, // Usar TailwindColors (amarelo)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
            "Atrasado"
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        $productName = $product ? $product->getName() : 'seu plano'; // Fallback
        return new Alert(
            $productName, // Título do alerta com o nome do produto
            "Seu plano está atrasado. Atualize seu pagamento para continuar aproveitando os recursos.",
            TailwindColors::BG_PRIMARY, // Usar TailwindColors (índigo), como o Bootstrap::BG_PRIMARY anterior
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('user_cards'); // Rota para gerenciar cartões
        return new Button(
            "Atualizar Pagamento",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Usar TailwindColors para background do botão
            TailwindColors::TEXT_WHITE // Usar TailwindColors para texto do botão
        );
    }
}