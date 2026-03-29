<?php

namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Repository\PaymentMethodsRepository;
use App\Repository\AbstractOrderRepository;
use App\Enum\OrderStatus;

class PaymentConfigurationGuard
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly PaymentMethodsRepository $paymentMethodsRepository
    ) {}

    /**
     * Verifica se possui pedidos pendentes que impedem a alteração
     */
    public function isConfigurationLocked(WorkspaceProfile $seller, ?array $blockingStatuses = null): bool
    {
        if (empty($blockingStatuses)) {
            $blockingStatuses = [
                OrderStatus::AWAITING_PAYMENT,
                OrderStatus::AWAITING_CONFIRMATION,
                OrderStatus::CONFIRMED
            ];
        }
        
        return $this->orderRepository->hasPendingOrdersForGateway($seller, $blockingStatuses);
    }

    /**
     * Verifica se um fluxo de pagamento (Online ou Na Entrega) possui pedidos 
     * que impedem a alteração de configurações globais desse fluxo.
     */
    public function isFlowLocked(WorkspaceProfile $seller, PaymentFlow $flow, array $statuses = []): bool
    {
        if (empty($statuses)) {
            $statuses = [
                OrderStatus::AWAITING_CONFIRMATION,
                OrderStatus::CONFIRMED,
                OrderStatus::AWAITING_PAYMENT,
                OrderStatus::PROCESSING
            ];
        }

        return $this->orderRepository->hasPendingOrdersByFlow($seller, $flow, $statuses);
    }

    public function isMethodLocked(WorkspaceProfile $seller, PaymentMethod $method): bool
    {
        // Buscamos as configurações atuais do vendedor
        $settings = $this->paymentMethodsRepository->findOneBy(['profile' => $seller]);
        
        if (!$settings) {
            return false;
        }

        // Mapeamos se o método está ativo agora
        $isActive = match($method) {
            PaymentMethod::PIX => $settings->isPixOnlineEnabled(),
            PaymentMethod::CREDIT_CARD => $settings->isCardOnlineEnabled(),
            PaymentMethod::TICKET => $settings->isTicketOnlineEnabled(),
            PaymentMethod::STORE_CREDIT => $settings->isAcceptStoreCredit(),
            PaymentMethod::CASH => $settings->isAcceptCash(),
            PaymentMethod::CARD_POS => $settings->isAcceptCardOnDelivery(),
            PaymentMethod::PIX_DELIVERY => $settings->isAcceptPixOnDelivery(),
            default => true 
        };

        // Se o método já está desativado, ele não está "travado" para edição.
        if (!$isActive) {
            return false;
        }

        return $this->orderRepository->hasPendingOrdersBySpecificMethod($seller, $method, [
            OrderStatus::AWAITING_PAYMENT,
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::CONFIRMED,
            OrderStatus::PROCESSING
        ]);
    }
}