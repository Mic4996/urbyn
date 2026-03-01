<?php

namespace App\Service\Subscription\Behavior;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Support\UI\Alert;
use App\Support\UI\Badge;
use App\Support\UI\Button;
use App\Support\UI\TailwindColors;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\RouterInterface;

#[AutoconfigureTag('app.subscription_status_behavior')]
class StatusIncomplete implements StatusBehaviorInterface
{
    public function __construct(private RouterInterface $router) {}

    private ?Subscription $subscription = null;
    public function setSubscription(Subscription $subscription): void
    {
        $this->subscription = $subscription;
    }

    public function getHandledStatus(): SubscriptionStatus
    {
        return SubscriptionStatus::INCOMPLETE;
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
            "Aguardando pagamento",
        );
    }

    public function getAlert(): Alert
    {
        return new Alert(
            "Pagamento pendente",
            "Seu pagamento para o plano {$this->subscription->getName()} está pendente. Assim que for confirmado, você terá acesso total.",
            TailwindColors::BG_WARNING, // Usar TailwindColors (amarelo)
            TailwindColors::TEXT_WHITE, // Usar TailwindColors
        );
    }

    public function getActionButton(): ?Button
    {
        // Rota para a página de gerenciamento de cartões ou de checkout para tentar novamente o pagamento
        $url = $this->router->generate('user_cards'); 
        return new Button(
            "Meus Cartões",
            $url,
            TailwindColors::BTN_PRIMARY_BG, // Usar TailwindColors para background do botão
            TailwindColors::TEXT_WHITE // Usar TailwindColors para texto do botão
        );
    }
}