<?php

namespace App\Service;

use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\DTO\OrderManagementData;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\DeliveryType;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Enum\PaymentMethod;
use App\Helper\RequestHelper;
use App\Repository\AbstractOrderRepository;
use App\Service\Order\OrderStatusTransitionManager;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

class AbstractOrderService
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly OrderStatusTransitionManager $orderStatusTransitionManager,
        private readonly PaymentService $paymentService,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Obtém o pedido associado a um pagamento específico.
     */
    public function getOrderByPayment(int $paymentId): ?AbstractOrder
    {
        return $this->orderRepository->findOneBy(['payment' => $paymentId]);
    }

    /**
     * Atualiza o status da ordem e notifica mudanças.
     */
/*     public function updateStatus(AbstractOrder $order, OrderStatus $newStatus, bool $dispatchEvent = true): void
    {
        $previousStatus = $order->getStatus();

        // Ignora se não houve mudança real
        if ($previousStatus === $newStatus) {
            return;
        }

        // Atualiza o status
        $order->setStatus($newStatus);
        $this->orderRepository->save($order, true);

        // Log estruturado
        $this->logger->info('[AbstractOrderService] Status da ordem atualizado', [
            'order_id' => $order->getId(),
            'previous' => $previousStatus->value ?? null,
            'new' => $newStatus->value,
        ]);

        // Despacha evento se habilitado
        if ($dispatchEvent) {
             $this->dispatcher->dispatchAsync(
                new OrderStatusChangedEvent(
                    orderId: $order->getId(),
                    previousStatus: $previousStatus,
                    newStatus: $newStatus
                )
            ); 
        }
    } */
    public function updateStatus(AbstractOrder $order, OrderStatus $newStatus, bool $dispatchEvent = true): void
    {
        $previousStatus = $order->getStatus();
        if ($previousStatus === $newStatus) return;

        $order->setStatus($newStatus);
        $this->em->persist($order);

        $this->logger->info('[OrderService] Status atualizado', [
            'order_id' => $order->getId(),
            'previous' => $previousStatus->value ?? null,
            'new' => $newStatus->value,
        ]);
    }

public function updateOrder(OrderManagementData $order, int $id): void
    {
        /** @var AbstractOrder|null $existingOrder */
        $existingOrder = $this->orderRepository->find($id);

        if (!$existingOrder) {
            throw new \RuntimeException('Pedido não encontrado.');
        }

        // Captura todos os valores antigos de forma organizada
        $oldValues = [
            'status' => $existingOrder->getStatus(),
            'paymentMethod' => $existingOrder->getPaymentMethod(),
            'deliveryType' => $existingOrder->getDeliveryType(),
            'scheduledAt' => $existingOrder->getScheduledAt(),
            'pickupAddressText' => $existingOrder->getPickupAddressText(),
            'deliveryAddressText' => $existingOrder->getDeliveryAddressText(),
        ];

        // Garante que todas as operações sejam atômicas
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($existingOrder, $order, $oldValues) {
            
            $newStatus = $order->status;

            // Lógica de atualização do Método de Pagamento
            if ($oldValues['paymentMethod'] !== $order->paymentMethod) {
                if ($oldValues['paymentMethod'] === PaymentMethod::ONLINE) {
                    $payment = $existingOrder->getPayment();
                    // Verificar se ja foi pago
                    if ($payment?->getStatus()->isPaid()) {
                        throw new \LogicException('Não é possível alterar o método de pagamento: o pedido já foi pago.');
                    }
                    if (!$this->paymentService->canChangePaymentMethod($payment)) {
                        throw new \LogicException('Não é possível alterar o método de pagamento: já existe uma transação em andamento ou concluída.');
                    }
                }
                $existingOrder->setPaymentMethod($order->paymentMethod);
            }

            // Atualiza os campos editáveis
            $existingOrder
                ->setScheduledAt($order->scheduledAt)
                ->setDeliveryType($order->deliveryType)
                ->setPickupAddressText($order->pickupAddressText)
                ->setDeliveryAddressText($order->deliveryAddressText);

            // Lógica de atualização de Status (incluindo log)
            if ($newStatus !== null && $oldValues['status'] !== $newStatus) {
                if (!$this->orderStatusTransitionManager->canTransition($existingOrder, $oldValues['status'], $newStatus)) {
                    throw new \LogicException(sprintf(
                        'Transição inválida de %s para %s.',
                        $oldValues['status']->label(),
                        $newStatus->label()
                    ));
                }

                $log = OrderChangeLog::forStatus(
                    $existingOrder,
                    $oldValues['status'],
                    $newStatus,
                    $existingOrder->getSellerName(),
                    sprintf('Status alterado de "%s" para "%s".', $oldValues['status']->label(), $newStatus->label())
                );
                $em->persist($log);
                
                // Aplica o novo status (esta linha parecia estar faltando no original)
                $existingOrder->setStatus($newStatus); 
            }

            // Delega a criação de logs de campos
            $this->logFieldChanges($existingOrder, $order, $oldValues, $em);

            // Persiste a entidade principal
            $em->persist($existingOrder);
            
            // O flush() é chamado automaticamente pelo wrapInTransaction
        });
    }

    /**
     * Cria logs para alterações de campos do pedido.
     */
    private function logFieldChanges(AbstractOrder $order, OrderManagementData $newData, array $oldValues, EntityManagerInterface $em): void
    {
        $sellerName = $order->getSellerName();

        // Log de mudança de Método de Pagamento
        if ($oldValues['paymentMethod'] !== $newData->paymentMethod) {
            $log = OrderChangeLog::forPaymentMethod(
                $order,
                $oldValues['paymentMethod']->getLabel(),
                $newData->paymentMethod?->getLabel(),
                $sellerName,
                sprintf('Método de pagamento alterado de "%s" para "%s".', $oldValues['paymentMethod']->getLabel(), $newData->paymentMethod?->getLabel())
            );
            $em->persist($log);
        }

        // Log de mudança de Tipo de Entrega
        if ($oldValues['deliveryType'] !== $newData->deliveryType) {
            $log = OrderChangeLog::forDeliveryType(
                $order,
                $oldValues['deliveryType']->getLabel(),
                $newData->deliveryType->getLabel(),
                $sellerName,
                sprintf('Tipo de entrega alterado de "%s" para "%s".', $oldValues['deliveryType']->getLabel(), $newData->deliveryType->getLabel())
            );
            $em->persist($log);
        }

        // Log de agendamento (data/hora)
        if ($oldValues['scheduledAt'] != $newData->scheduledAt) {
            $isDelivery = $order->getDeliveryType()->isDelivery();
            $log = new OrderChangeLog(
                $order,
                $isDelivery ? OrderChangeField::SCHEDULED_AT_DELIVERY : OrderChangeField::SCHEDULED_AT_PICKUP,
                $oldValues['scheduledAt']?->format('Y-m-d H:i'),
                $newData->scheduledAt?->format('Y-m-d H:i'),
                $sellerName,
                sprintf(
                    'Horário reagendado de "%s" para "%s".',
                    $oldValues['scheduledAt']?->format('d/m/Y H:i') ?? '—',
                    $newData->scheduledAt?->format('d/m/Y H:i') ?? '—'
                )
            );
            $em->persist($log);
        }

        // Log de mudança de Local de Retirada
        if ($oldValues['pickupAddressText'] !== $newData->pickupAddressText) {
            $log = new OrderChangeLog(
                $order,
                OrderChangeField::PICKUP_ADDRESS,
                $oldValues['pickupAddressText'],
                $newData->pickupAddressText,
                $sellerName,
                sprintf(
                    'Local de retirada alterado de "%s" para "%s".',
                    $oldValues['pickupAddressText'] ?? '—',
                    $newData->pickupAddressText ?? '—'
                )
            );
            $em->persist($log);
        }

        // Log de mudança de Endereço de Entrega
        if ($oldValues['deliveryAddressText'] !== $newData->deliveryAddressText) {
            $log = new OrderChangeLog(
                $order,
                OrderChangeField::DELIVERY_ADDRESS,
                $oldValues['deliveryAddressText'],
                $newData->deliveryAddressText,
                $sellerName,
                sprintf(
                    'Endereço de entrega alterado de "%s" para "%s".',
                    $oldValues['deliveryAddressText'] ?? '—',
                    $newData->deliveryAddressText ?? '—'
                )
            );
            $em->persist($log);
        }
    }

/*     public function updateOrder(OrderManagementData $order, int $id): void
    {
        
        $existingOrder = $this->orderRepository->find($id);

        if (!$existingOrder) {
            throw new \RuntimeException('Pedido não encontrado.');
        }

        $oldStatus = $existingOrder->getStatus();
        $newStatus = $order->status;

        // Captura valores antigos antes de atualizar
        $oldPaymentMethod = $existingOrder->getPaymentMethod();
        $oldDeliveryType = $existingOrder->getDeliveryType();
        $oldScheduledAt = $existingOrder->getScheduledAt();
        $oldPickupAddressText = $existingOrder->getPickupAddressText();
        $oldDeliveryAddressText = $existingOrder->getDeliveryAddressText();

        // Verificar se e uma alteração do methodo de pagamento
        if ($oldPaymentMethod !== $order->paymentMethod) {
            if ($oldPaymentMethod === PaymentMethod::ONLINE) {
                $payment = $existingOrder->getPayment();
                // Verificar se ja foi pago
                if ($payment?->getStatus()->isPaid()) {
                    throw new \LogicException('Não é possível alterar o método de pagamento: o pedido já foi pago.');
                }
                if (!$this->paymentService->canChangePaymentMethod($payment)) {
                    throw new \LogicException('Não é possível alterar o método de pagamento: já existe uma transação em andamento ou concluída.');
                }
                $existingOrder->setPaymentMethod($order->paymentMethod);
            }else{
                $existingOrder->setPaymentMethod($order->paymentMethod);
            }
        }

        // Atualiza os campos editáveis
        $existingOrder
            ->setScheduledAt($order->scheduledAt)
            ->setDeliveryType($order->deliveryType)
            ->setPickupAddressText($order->pickupAddressText)
            ->setDeliveryAddressText($order->deliveryAddressText);

        // Log de mudança de Status
        if ($newStatus !== null && $oldStatus !== $newStatus) {
            if (!$this->orderStatusTransitionManager->canTransition($existingOrder, $oldStatus, $newStatus)) {
                throw new \LogicException(sprintf(
                    'Transição inválida de %s para %s.',
                    $oldStatus->label(),
                    $newStatus->label()
                ));
            }

            $log = OrderChangeLog::forStatus(
                $existingOrder,
                $oldStatus,
                $newStatus,
                $existingOrder->getSellerName(),
                sprintf('Status alterado de "%s" para "%s".', $oldStatus->label(), $newStatus->label())
            );

            $this->em->persist($log);
        }

        // Log de mudança de Método de Pagamento
        if ($oldPaymentMethod !== $order->paymentMethod) {
            $log = OrderChangeLog::forPaymentMethod(
                $existingOrder,
                $oldPaymentMethod->getLabel(),
                $order->paymentMethod?->getLabel(),
                $existingOrder->getSellerName(),
                sprintf('Método de pagamento alterado de "%s" para "%s".', $oldPaymentMethod->getLabel(), $order->paymentMethod?->getLabel())
            );
            $this->em->persist($log);
        }

        // Log de mudança de Tipo de Entrega
        if ($oldDeliveryType !== $order->deliveryType) {
            $log = OrderChangeLog::forDeliveryType(
                $existingOrder,
                $oldDeliveryType->getLabel(),
                $order->deliveryType->getLabel(),
                $existingOrder->getSellerName(),
                sprintf('Tipo de entrega alterado de "%s" para "%s".', $oldDeliveryType->getLabel(), $order->deliveryType->getLabel())
            );
            $this->em->persist($log);
        }

        // Log de agendamento (data/hora)
        if ($oldScheduledAt != $order->scheduledAt) {
            $isDelivery = $existingOrder->getDeliveryType()->isDelivery();
            $log = new OrderChangeLog(
                $existingOrder,
                $isDelivery ? OrderChangeField::SCHEDULED_AT_DELIVERY : OrderChangeField::SCHEDULED_AT_PICKUP,
                $oldScheduledAt?->format('Y-m-d H:i'),
                $order->scheduledAt?->format('Y-m-d H:i'),
                $existingOrder->getSellerName(),
                sprintf(
                    'Horário reagendado de "%s" para "%s".',
                    $oldScheduledAt?->format('d/m/Y H:i') ?? '—',
                    $order->scheduledAt?->format('d/m/Y H:i') ?? '—'
                )
            );
            $this->em->persist($log);
        }

        // Log de mudança de Local de Retirada
        if ($oldPickupAddressText !== $order->pickupAddressText) {
            $log = new OrderChangeLog(
                $existingOrder,
                OrderChangeField::PICKUP_ADDRESS,
                $oldPickupAddressText,
                $order->pickupAddressText,
                $existingOrder->getSellerName(),
                sprintf(
                    'Local de retirada alterado de "%s" para "%s".',
                    $oldPickupAddressText ?? '—',
                    $order->pickupAddressText ?? '—'
                )
            );
            $this->em->persist($log);
        }

        // Log de mudança de Endereço de Entrega
        if ($oldDeliveryAddressText !== $order->deliveryAddressText) {
            $log = new OrderChangeLog(
                $existingOrder,
                OrderChangeField::DELIVERY_ADDRESS,
                $oldDeliveryAddressText,
                $order->deliveryAddressText,
                $existingOrder->getSellerName(),
                sprintf(
                    'Endereço de entrega alterado de "%s" para "%s".',
                    $oldDeliveryAddressText ?? '—',
                    $order->deliveryAddressText ?? '—'
                )
            );
            $this->em->persist($log);
        }

        // Persiste alterações no pedido
        $this->em->persist($existingOrder);
        $this->em->flush();
    } */


    public function markAsPaid(AbstractOrder $order, ?string $gatewayName = null): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $gatewayName) {
            $this->updateStatus($order, OrderStatus::PAID, false);

            // Recupera o status anterior (por exemplo, antes do pagamento)
            $oldStatus = $order->getStatus();

            // Atualiza o status do pedido
            $order->setStatus(OrderStatus::PAID);

            // Cria o log genérico da mudança de status
            $log = OrderChangeLog::forStatus(
                $order,
                $oldStatus,
                OrderStatus::PAID,
                $order->getSellerName(),
                $gatewayName !== null
                    ? sprintf('Pagamento confirmado via %s.', ucfirst($gatewayName))
                    : 'Pagamento confirmado.'
            );

            $em->persist($log);
            $em->flush();
        });
    }

        /*
    public function markAsPaymentFailed(AbstractOrder $order): void
    {
        $this->updateStatus($order, OrderStatus::PAYMENT_FAILED);
    }
    public function markAsRefunded(AbstractOrder $order): void
    {
        $this->updateStatus($order, OrderStatus::PAYMENT_REFUNDED);
    } */

    public function getOrdersBySeller(Request $request, WorkspaceProfile $seller): array
    {
        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->orderRepository->getOrdersBySeller(
            $seller, 
            $currentPage, 
            $limitRows
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = $result['totalPages'];

        // Junta os resultados com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }

    public function getOrderBySellerDetails(int $id, WorkspaceProfile $seller): ?AbstractOrder
    {
        return $this->orderRepository->findOneBy(['id' => $id, 'seller' => $seller]);
    }
}
