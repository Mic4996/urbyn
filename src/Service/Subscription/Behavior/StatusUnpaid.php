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

class StatusUnpaid implements StatusBehaviorInterface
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
            TailwindColors::BG_DANGER, // Usar TailwindColors (vermelho)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
            "Não Pago",
        );
    }

    public function getAlert(): Alert
    {
        $product = $this->getProduct();
        $productName = $product ? $product->getName() : 'seu plano'; // Fallback
        return new Alert(
            "Pagamento em atraso",
            "Não conseguimos processar seu pagamento. Os recursos do seu plano {$productName} foram temporariamente suspensos. Atualize seus dados de pagamento.",
            TailwindColors::BG_DANGER, // Usar TailwindColors (vermelho)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('user_cards'); // Rota para gerenciar cartões
        return new Button(
            "Atualizar Cartão",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Usar TailwindColors para background do botão primário
            TailwindColors::TEXT_WHITE // Usar TailwindColors para texto do botão
        );
    }

}