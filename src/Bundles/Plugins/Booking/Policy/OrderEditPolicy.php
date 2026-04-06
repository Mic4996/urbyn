<?php

namespace App\Bundles\Plugins\Booking\Policy;

use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;

class OrderEditPolicy
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly AbstractOrderService $orderService
    ) {}

    public function getAllowedFields(AbstractOrder $order): array
    {
        $fields = [];
        $status = $order->getStatus();
        // Contar ajustes
        $adjustmentsCount = $order->getAdjustments()->count();
        
        // BLOQUEIO TOTAL: Status terminais ou iniciais sem confirmação
        if (in_array($status, [ 
            OrderStatus::CANCELED, 
            OrderStatus::COMPLETED
        ], true)) {
            return $fields;
        }

        $payment = $this->orderService->getLatestPayment($order);
        $hasActivePayment = $this->paymentService->isValidPayment($payment);
        $isApproved = $this->orderService->hasApprovedPayment($order);
        
        // Novas flags de controle de "Momento"
        //$isPostPaymentAction = in_array($status, [OrderStatus::PAID, OrderStatus::PROCESSING, OrderStatus::READY, OrderStatus::DELIVERING]);
        $isAlreadyExecuting = in_array($status, [OrderStatus::PROCESSING, OrderStatus::READY, OrderStatus::DELIVERING]);

        // REGRA PARA LOGÍSTICA (Entrega vs Retirada)
        // Bloqueia se: Já foi pago OU se já está em processamento/entrega
        if (!$isApproved && !$isAlreadyExecuting && !$hasActivePayment) {
            $fields[] = OrderChangeField::LOGISTICS;
        }

        // REGRA PARA FLUXO DE PAGAMENTO (Online vs Entrega)
        // Esta é a mais sensível. Se houver um pagamento criado (mesmo que pendente), 
        // ou se o pedido já foi confirmado e avançou, não muda mais.
        if (!$isApproved && !$hasActivePayment && $status === OrderStatus::CONFIRMED) {
            $fields[] = OrderChangeField::PAYMENT_FLOW;
        } else if (!$isApproved && !$hasActivePayment && $status === OrderStatus::AWAITING_PAYMENT) {
            // Permite mudar o fluxo de pagamento apenas antes da confirmação, desde que não haja um pagamento ativo
            $fields[] = OrderChangeField::PAYMENT_FLOW;
        }

        // REGRA PARA AGENDAMENTO (Schedule)
        // Pode mudar até o momento em que sai para entrega/fica pronto
        if (!$isAlreadyExecuting && $status !== OrderStatus::READY) {
            $fields[] = OrderChangeField::SCHEDULE;
        }
        
        // --- REGRA PARA AJUSTES FINANCEIROS (Taxas/Descontos) ---
        // SÓ permite enquanto o gestor não confirmou o pedido. 
        // Confirmou? O valor vira "pedra".
        if ($status === OrderStatus::AWAITING_CONFIRMATION && $adjustmentsCount < 3) {
            $fields[] = OrderChangeField::ADJUSTMENTS;
        }
        
        return $fields;
    }

    public function canEditField(AbstractOrder $order, OrderChangeField $field): bool
    {
        return in_array($field, $this->getAllowedFields($order), true);
    }
}