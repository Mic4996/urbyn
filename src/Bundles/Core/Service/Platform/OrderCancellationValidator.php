<?php

namespace App\Bundles\Core\Service\Platform;

use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderStatus;

class OrderCancellationValidator
{
    /**
     * Define se o CLIENTE final pode solicitar o cancelamento.
     * * Regra: O cliente pode cancelar enquanto o pedido for um rascunho,
     * enquanto aguarda a confirmação ou enquanto aguarda o pagamento.
     * Uma vez CONFIRMADO pelo lojista ou PAGO, o cancelamento exige intervenção do gestor.
     */
    public function canCustomerCancel(AbstractOrder $order): bool
    {
        $allowedStatuses = [
            //OrderStatus::DRAFT,
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::AWAITING_PAYMENT,
        ];

        return in_array($order->getStatus(), $allowedStatuses, true);
    }

    /**
     * Define se o GESTOR/VENDEDOR pode cancelar o pedido.
     * * Regra: O gestor pode cancelar em qualquer estágio operacional, 
     * exceto se o pedido já estiver em estados finais (concluído ou já cancelado).
     */
    public function canManagerCancel(AbstractOrder $order): bool
    {
        $finalStatuses = [
            OrderStatus::COMPLETED,
            OrderStatus::CANCELED,
            OrderStatus::REJECTED_NO_STOCK,
            OrderStatus::REJECTED_END_ESPEDIENT,
        ];

        return !in_array($order->getStatus(), $finalStatuses, true);
    }
}