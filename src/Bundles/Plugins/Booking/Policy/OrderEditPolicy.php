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

        // BLOQUEIO TOTAL: Status terminais ou iniciais sem confirmação
        if (in_array($status, [
            OrderStatus::AWAITING_CONFIRMATION, 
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
        }

        // REGRA PARA AGENDAMENTO (Schedule)
        // Pode mudar até o momento em que sai para entrega/fica pronto
        if (!$isAlreadyExecuting && $status !== OrderStatus::READY) {
            $fields[] = OrderChangeField::SCHEDULE;
        }
        
        // REGRA PARA AJUSTES (Descontos/Taxas)
        // Estritamente proibido após o pagamento ou se já estiver pronto
        if (!$isApproved && !$isAlreadyExecuting && !$hasActivePayment) {
            $fields[] = OrderChangeField::ADJUSTMENTS;
        }
        
        return $fields;
    }

/*     public function getAllowedFields(AbstractOrder $order): array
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
    } */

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