<?php

namespace App\Service;

use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\DTO\OrderManagementData;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\OrderActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use App\Event\Order\OrderUpdatedEvent;
use App\Helper\RequestHelper;
use App\Repository\AbstractOrderRepository;
use App\Service\Order\OrderStatusTransitionManager;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;

class AbstractOrderService
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly OrderStatusTransitionManager $orderStatusTransitionManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly PaymentService $paymentService,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Cancela um pedido a pedido
     */
    public function cancel(AbstractOrder $order, string $reason, OrderActionSource $source): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $reason, $source) {
            $previousStatus = $order->getStatus();

            $success = $this->orderStatusTransitionManager->transition(
                $order,
                OrderStatus::CANCELED,
                $source
            );

            if (!$success) {
                throw new \LogicException('Não foi possível cancelar o pedido: Transição inválida.');
            }

            // Dispara o evento (O Subscriber de Log e Notificação rodará aqui dentro)
            $this->eventDispatcher->dispatch(
                new OrderCanceledEvent(
                    $order, 
                    $previousStatus, 
                    $reason, 
                    $source
                ),
                OrderCanceledEvent::NAME
            );
        });
    } 

    /**
     * Obtém o pedido associado a um pagamento específico.
     */
    public function getOrderByPayment(int $paymentId): ?AbstractOrder
    {
        return $this->orderRepository->findOneBy(['payment' => $paymentId]);
    }

    public function updateOrder(OrderManagementData $data, int $id): void
    {
        /** @var AbstractOrder|null $existingOrder */
        $existingOrder = $this->orderRepository->find($id);

        if (!$existingOrder) {
            throw new \RuntimeException('Pedido não encontrado.');
        }

        // Snapshot do estado atual usando o DTO
        $oldData = OrderManagementData::fromOrder($existingOrder);

        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($existingOrder, $data, $oldData) {

            // Validação e Atualização do Método de Pagamento
            if ($oldData->paymentFlow !== $data->paymentFlow) {
                if ($oldData->paymentFlow === PaymentFlow::ONLINE) {
                    $payment = $existingOrder->getPayment();
                    if ($payment?->getStatus()->isPaid() || !$this->paymentService->canChangePaymentMethod($payment)) {
                        throw new \LogicException('Não é possível alterar o pagamento: transação já processada ou em andamento.');
                    }
                }
                $existingOrder->setPaymentFlow($data->paymentFlow);
            }

            // Atualiza os campos básicos
            $existingOrder
                ->setScheduledAt($data->scheduledAt)
                ->setDeliveryType($data->deliveryType)
                ->setPickupAddressText($data->pickupAddressText)
                ->setDeliveryAddressText($data->deliveryAddressText);

            // Lógica de Status (via TransitionManager para garantir validação de fluxo)
            if ($data->status && $oldData->status !== $data->status) {
                $this->orderStatusTransitionManager->transition(
                    $existingOrder,
                    $data->status,
                    OrderActionSource::SELLER
                );
            }

            // Detectar mudanças nos campos para o Evento de Notificação/Log
            $changedFields = $this->computeChangedFields($oldData, $data);

            if (!empty($changedFields)) {
                $this->eventDispatcher->dispatch(
                    new OrderFieldsUpdatedEvent($existingOrder, $changedFields, OrderActionSource::SELLER),
                    OrderFieldsUpdatedEvent::NAME
                );
            }

            $em->persist($existingOrder);
        });
    }

    private function computeChangedFields(OrderManagementData $old, OrderManagementData $new): array
    {
        // Mapeamento: 'propriedade_no_dto' => OrderChangeField::ENUM_CASE
        $map = [
            'scheduledAt'         => OrderChangeField::SCHEDULED_AT_DELIVERY,
            'deliveryAddressText' => OrderChangeField::DELIVERY_ADDRESS,
            'pickupAddressText'   => OrderChangeField::PICKUP_ADDRESS,
            'paymentFlow'         => OrderChangeField::PAYMENT_FLOW,
            'deliveryType'        => OrderChangeField::DELIVERY_TYPE,
        ];

        $changed = [];

        foreach ($map as $property => $fieldEnum) {
            $oldVal = $old->{$property};
            $newVal = $new->{$property};

            $isChanged = false;

            if ($oldVal instanceof \DateTimeInterface && $newVal instanceof \DateTimeInterface) {
                $isChanged = $oldVal->format('U') !== $newVal->format('U');
            } else {
                $isChanged = $oldVal !== $newVal;
            }

            if ($isChanged) {
                $changed[] = $fieldEnum;
            }
        }

        return $changed;
    }

/*     public function updateOrder(OrderManagementData $order, int $id): void
    {
        $existingOrder = $this->orderRepository->find($id);

        if (!$existingOrder) {
            throw new \RuntimeException('Pedido não encontrado.');
        }

        // Captura todos os valores antigos de forma organizada
        $oldValues = [
            'status' => $existingOrder->getStatus(),
            'paymentFlow' => $existingOrder->getPaymentFlow(),
            'deliveryType' => $existingOrder->getDeliveryType(),
            'scheduledAt' => $existingOrder->getScheduledAt() ? clone $existingOrder->getScheduledAt() : null, //Evitar referência
            'pickupAddressText' => $existingOrder->getPickupAddressText(),
            'deliveryAddressText' => $existingOrder->getDeliveryAddressText(),
        ];

        // Garante que todas as operações sejam atômicas
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($existingOrder, $order, $oldValues) {

            $newStatus = $order->status ?? $oldValues['status'];
            $statusChanged = $newStatus !== null && $oldValues['status'] !== $newStatus;
            
            $fieldsToWatch = ['scheduledAt', 'deliveryAddressText', 'pickupAddressText'];
            $changedFields = [];

            foreach ($fieldsToWatch as $field) {
                $old = $oldValues[$field];
                $new = $order->{$field};

                if ($old !== $new && $old !== null && $new !== null) {
                    $changedFields[] = $field;
                }
            }

            // Lógica de atualização do Fluxo de Pagamento
            if ($oldValues['paymentFlow'] !== $order->paymentFlow) {
                if ($oldValues['paymentFlow'] === PaymentFlow::ONLINE) {
                    $payment = $existingOrder->getPayment();
                    // Verificar se ja foi pago
                    if ($payment?->getStatus()->isPaid()) {
                        throw new \LogicException('Não é possível alterar o método de pagamento: o pedido já foi pago.');
                    }
                    if (!$this->paymentService->canChangePaymentMethod($payment)) {
                        throw new \LogicException('Não é possível alterar o método de pagamento: já existe uma transação em andamento ou concluída.');
                    }
                }
                $existingOrder->setPaymentFlow($order->paymentFlow);
            }

            // Atualiza os campos editáveis
            $existingOrder
                ->setScheduledAt($order->scheduledAt)
                ->setDeliveryType($order->deliveryType)
                ->setPickupAddressText($order->pickupAddressText)
                ->setDeliveryAddressText($order->deliveryAddressText);

            // Lógica de atualização de Status (incluindo log)
            if ($statusChanged) {

                $this->orderStatusTransitionManager->transition(
                    $existingOrder,
                    $newStatus,
                    OrderActionSource::SELLER
                );
            }

            $em->persist($existingOrder);

            if (count($changedFields) > 0) {
                $this->eventDispatcher->dispatch(
                    new OrderFieldsUpdatedEvent($existingOrder, $changedFields, OrderActionSource::SELLER),
                    OrderFieldsUpdatedEvent::NAME
                );
            }
        });
    } */

    /**
     * Cria logs para alterações de campos do pedido.
     */
/*     private function logFieldChanges(AbstractOrder $order, OrderManagementData $newData, array $oldValues, EntityManagerInterface $em): void
    {
        // Log de mudança de Método de Pagamento
        if ($oldValues['paymentFlow'] !== $newData->paymentFlow) {
            $log = OrderChangeLog::forPaymentMethod(
                $order,
                $oldValues['paymentFlow']->getLabel(),
                $newData->paymentFlow?->getLabel(),
                OrderActionSource::SELLER,
                sprintf('Fluxo de pagamento alterado de "%s" para "%s".', $oldValues['paymentFlow']->getLabel(), $newData->paymentFlow?->getLabel())
            );
            $em->persist($log);
        }

        // Log de mudança de Tipo de Entrega
        if ($oldValues['deliveryType'] !== $newData->deliveryType) {
            $log = OrderChangeLog::forDeliveryType(
                $order,
                $oldValues['deliveryType']->getLabel(),
                $newData->deliveryType->getLabel(),
                OrderActionSource::SELLER,
                sprintf('Tipo de entrega alterado de "%s" para "%s".', $oldValues['deliveryType']->getLabel(), $newData->deliveryType->getLabel())
            );
            $em->persist($log);
        }

        // Log de agendamento (data/hora)
        if ($oldValues['scheduledAt']?->format('Y-m-d H:i') !== $newData->scheduledAt?->format('Y-m-d H:i')) {
            $isDelivery = $order->getDeliveryType()->isDelivery();
            $log = new OrderChangeLog(
                $order,
                $isDelivery ? OrderChangeField::SCHEDULED_AT_DELIVERY : OrderChangeField::SCHEDULED_AT_PICKUP,
                $oldValues['scheduledAt']?->format('Y-m-d H:i'),
                $newData->scheduledAt?->format('Y-m-d H:i'),
                OrderActionSource::SELLER,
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
                OrderActionSource::SELLER,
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
                OrderActionSource::SELLER,
                sprintf(
                    'Endereço de entrega alterado de "%s" para "%s".',
                    $oldValues['deliveryAddressText'] ?? '—',
                    $newData->deliveryAddressText ?? '—'
                )
            );
            $em->persist($log);
        }
    } */

    public function updateStatus(AbstractOrder $order, OrderStatus $newStatus): void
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
                OrderActionSource::PAYMENT_GATEWAY,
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
