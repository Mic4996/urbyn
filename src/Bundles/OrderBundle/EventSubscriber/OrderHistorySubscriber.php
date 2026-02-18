<?php

namespace App\Bundles\OrderBundle\EventSubscriber;

use App\Bundles\OrderBundle\Event\OrderPaymentAttemptFailedEvent;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\OrderChangeLog;
use App\Enum\ActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderCreatedEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderStatusChangedEvent;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class OrderHistorySubscriber implements EventSubscriberInterface
{
    public function __construct(private readonly EntityManagerInterface $em) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderCreatedEvent::NAME       => 'logCreation',
            OrderStatusChangedEvent::NAME => 'logStatusChange',
            OrderFieldsUpdatedEvent::NAME => 'logFieldsUpdate',
            OrderCanceledEvent::NAME     => 'logOrderCanceled',
            OrderPaymentAttemptFailedEvent::class => 'logPaymentAttemptFailure'
        ];
    }

    public function logOrderCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: $event->getPreviousStatus(),
            newValue: OrderStatus::CANCELED,
            source: $event->getSource(),
            note: $event->getReason() ?? 'Pedido cancelado.'
        );

        $this->em->persist($log);
    }
    

    public function logCreation(OrderCreatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: OrderStatus::DRAFT,
            newValue: $order->getStatus(),
            source: ActionSource::CUSTOMER,
            note: 'Pedido finalizado e aguardando confirmação do estabelecimento.'
        );

        $this->em->persist($log);
    }

    public function logStatusChange(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: $event->getOldStatus(),
            newValue: $event->getNewStatus(),
            source: $event->getSource(),
            note: $event->getReason() ?? sprintf('Status alterado para %s', $event->getNewStatus()->label())
        );
        $this->em->persist($log);
    }

    public function logFieldsUpdate(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof AbstractOrder) return;

        foreach ($event->getChangedFields() as $fieldEnum) {
            $newValue = $this->resolveValueByEnum($order, $fieldEnum);
            $note = $this->generateFieldNote($fieldEnum, $newValue);
            
            $log = new OrderChangeLog(
                order: $order,
                field: $fieldEnum,
                oldValue: null, 
                newValue: $newValue,
                source: $event->getSource(),
                note: $event->getNote() ?? $note
            );
            $this->em->persist($log);
        }
    }

    public function logPaymentAttemptFailure(OrderPaymentAttemptFailedEvent $event): void
    {
        $order = $event->getOrder();
        $remaining = $event->getAttemptsRemaining();

        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: null,
            newValue: OrderStatus::AWAITING_PAYMENT,
            source: ActionSource::PAYMENT_GATEWAY,
            note: sprintf(
                "Tentativa de pagamento #%d falhou. Motivo: %s. Tentativas restantes: %d",
                $event->getPaymentId(),
                $event->getFailureReason() ?: 'Expirado/Recusado',
                $remaining
            )
        );

        $this->em->persist($log);
    }

    /**
     * Gera uma nota amigável para o log interno do sistema.
     */
    private function generateFieldNote(OrderChangeField $field, ?string $newValue): string
    {
        return match ($field) {
            OrderChangeField::PAYMENT_FLOW => "O fluxo de pagamento foi definido como: {$newValue}.",
            OrderChangeField::PAYMENT_METHOD => "O método de pagamento foi definido como: {$newValue}.",
            OrderChangeField::LOGISTICS => "O tipo de recebimento mudou para: {$newValue}.",
            OrderChangeField::SCHEDULE => "O agendamento foi atualizado para: {$newValue}.",
            OrderChangeField::ADJUSTMENTS => "Um ajuste financeiro foi aplicado ao pedido.",
            default => "O campo {$field->label()} foi atualizado para: {$newValue}."
        };
    }

    /**
     * Converte o valor atual do campo na entidade para uma representação em string.
     */
    private function resolveValueByEnum(AbstractOrder $order, OrderChangeField $field): ?string
    {
        return match ($field) {
            OrderChangeField::PAYMENT_FLOW => $order->getPaymentFlow()?->getLabel(),
            OrderChangeField::PAYMENT_METHOD => $order->getPaymentMethod()?->getLabel(),
            OrderChangeField::LOGISTICS => $order->getDeliveryType()?->getLabel(),
            OrderChangeField::SCHEDULE => $order->getScheduledAt()?->format('d/m/Y H:i'),
            OrderChangeField::ADJUSTMENTS => (string) ($order->getAdjustmentsTotalCents() / 100),
            default => null,
        };
    }
}