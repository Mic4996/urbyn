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

class StatusTrialing implements StatusBehaviorInterface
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
        return SubscriptionStatus::TRIALING;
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
            TailwindColors::TEXT_DARK, // Usar TailwindColors (texto escuro)
            "Teste grátis",
        );
    }

    /**
     * Retorna o número de dias restantes do período de teste.
     * @return int Número de dias restantes.
     */
    private function getTrialDaysLeft(): int
    {
        if ($this->subscription === null || $this->subscription->getTrialEndsAt() === null) {
            return 0;
        }

        $now = new \DateTime();
        $interval = $now->diff($this->subscription->getTrialEndsAt());
        return (int)$interval->format('%a');
    }

    public function getAlert(): Alert
    {
        $product = $this->subscription->getProduct(); // Assumindo que subscription e product não são null aqui
        $productName = $product ? $product->getName() : 'seu plano'; // Fallback
        $trialDaysLeft = $this->getTrialDaysLeft();

        return new Alert(
            $productName, // Título do alerta com o nome do produto
            sprintf(
                "Você está em um período de teste gratuito. Você tem %s restantes.",
                $trialDaysLeft > 1 ? $trialDaysLeft . " dias" : "menos de um dia"
            ),
            TailwindColors::BG_PRIMARY, // Usar TailwindColors (índigo)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        $url = $this->router->generate('app_user.subscription'); // Rota para gerenciar assinatura
        return new Button(
            "Gerenciar assinatura",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Usar TailwindColors para background do botão primário
            TailwindColors::TEXT_WHITE // Usar TailwindColors para texto do botão
        );
    }
}