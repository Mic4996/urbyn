<?php

namespace App\Bundles\Plugins\Booking\Policy;

use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;

class OrderEditPolicy
{
    public function __construct(
        private readonly PaymentService $paymentService
    ) {}

    public function getAllowedFields(AbstractOrder $order): array
    {
        $fields = [];
        $status = $order->getStatus();

        // Bloqueio Global: Pedidos cancelados, em entrega ou aguardando aprovação inicial
        // Se o lojista ainda não confirmou o pedido, não deve mexer em valores/logística
        if (in_array($status, [OrderStatus::AWAITING_CONFIRMATION, OrderStatus::AWAITING_PAYMENT, OrderStatus::CANCELED, OrderStatus::COMPLETED], true)) {
            return $fields;
        }

        $payment = $order->getPayment();
        $hasActivePayment = $this->paymentService->isValidPayment($payment);
        $isApproved = $order->hasApprovedPayment();
        $isOnDelivery = $order->getPaymentFlow()->isOnDelivery();
        $isDelivering = $status === OrderStatus::DELIVERING;

        // Regra para Logística: 
        // Pode editar se: Não está aprovado E (É pagamento na entrega OU não tem transação ativa)
        // E logicamente, não pode editar se já saiu para entrega.
        if (!$isApproved && !$isDelivering && ($isOnDelivery || !$hasActivePayment)) {
            $fields[] = OrderChangeField::LOGISTICS;
        }

        // Regra para Fluxo de Pagamento:
        // Mais restrito: Só se não houver NADA de transação iniciada e não estiver em rota.
        if (!$isApproved && !$hasActivePayment && !$isDelivering) {
            $fields[] = OrderChangeField::PAYMENT_FLOW;
        }

        // Regra para Agendamento e Ajustes
        if ($this->isOperable($order)) {
            $fields[] = OrderChangeField::SCHEDULE;
        }

        if ($this->isOperable($order) && !$isApproved) {
            $fields[] = OrderChangeField::ADJUSTMENTS;
        }
        
        return $fields;
    }

    private function isOperable(AbstractOrder $order): bool
    {
        return in_array($order->getStatus(), [
            OrderStatus::CONFIRMED,
            OrderStatus::AWAITING_PAYMENT,
            OrderStatus::PAID,
            OrderStatus::PROCESSING,
            OrderStatus::READY
        ], true);
    }

    public function canEditField(AbstractOrder $order, OrderChangeField $field): bool
    {
        return in_array($field, $this->getAllowedFields($order), true);
    }
}