<?php

namespace App\Service\Subscription\Behavior;

use App\Entity\UserSubscription;
use App\Enum\SubscriptionStatus;
use App\Support\UI\Alert;
use App\Support\UI\Badge;
use App\Support\UI\Button;

interface StatusBehaviorInterface
{
    /**
     * Define a assinatura que este comportamento manipula.
     * @param UserSubscription $subscription
     */
    public function setSubscription(UserSubscription $subscription): void;

    /**
     * Retorna o status da assinatura que este comportamento manipula.
     * @return SubscriptionStatus
     */
    public function getHandledStatus(): SubscriptionStatus;

    /**
     * Se o usuário tem uma assinatura valida.
     * @return bool
     */
    public function isSubscriber(): bool;

    /** 
     * Se deve mostrar a tabela de preço ao usuario 
     * @return bool
     */
    public function shouldShowPricingTable(): bool;

    /**
     * Retorna os dados do badge visual a ser exibido no sistema.
     * @return Badge
     */
    public function getStatusBadge(): Badge;

    /**
     * Retorna os dados do alerta visual a ser exibido no sistema.
     * @return Alert
     */
    public function getAlert(): Alert;

    /**
     * Retorna o botão de ação a ser exibido no sistema.
     * @return string|null
     */
    public function getActionButton(): ?Button;

}
