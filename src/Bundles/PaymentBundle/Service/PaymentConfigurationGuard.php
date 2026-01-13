<?php
namespace App\Bundles\PaymentBundle\Service;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Repository\AbstractOrderRepository;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;

class PaymentConfigurationGuard
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository
    ) {}

    /**
     * Verifica se possui pedidos pendentes que impedem a alteração
     */
    public function isConfigurationLocked(WorkspaceProfile $seller, ?array $blockingStatuses = null): bool
    {
        $blockingStatuses ??= [
            OrderStatus::AWAITING_PAYMENT,
            OrderStatus::AWAITING_CONFIRMATION,
            OrderStatus::CONFIRMED
        ];
        
        return $this->orderRepository->hasPendingOrdersForGateway($seller, $blockingStatuses);
    }

    public function isMethodTypeLocked(WorkspaceProfile $seller, PaymentMethod $method, array $statuses = []): bool
    {
        // Se não passarmos status, usamos os padrões de bloqueio
        if (empty($statuses)) {
            $statuses = [
                OrderStatus::AWAITING_CONFIRMATION,
                OrderStatus::CONFIRMED,
                OrderStatus::AWAITING_PAYMENT,
                OrderStatus::PROCESSING
            ];
        }

        // Buscamos se existe algum pedido para este vendedor, neste método, nestes status
        return $this->orderRepository->hasPendingOrdersByMethodType($seller, $method, $statuses);
    }
}