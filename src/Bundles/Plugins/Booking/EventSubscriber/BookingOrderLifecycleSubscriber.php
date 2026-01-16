<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\PaymentBundle\Entity\PaymentRefund;
use App\Bundles\PaymentBundle\Service\PaymentRefundService;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Service\OrderService;
use App\Entity\OrderChangeLog;
use App\Enum\OrderActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderCreatedEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Event\Order\OrderLifecycleEvent;
use App\Event\Order\OrderStatusChangedEvent;
use App\Event\Order\OrderUpdatedEvent;
use App\Helper\NumberHelper;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Orquestra o ciclo de vida de pedidos do plugin Booking.
 * Gerencia notificações e efeitos colaterais (estoque, agenda).
 */
class BookingOrderLifecycleSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly NotificationService $notificationService,
        private readonly OrderService $orderService,
        private readonly PaymentRefundService $paymentRefundService,
        private readonly EntityManagerInterface $em,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            OrderFieldsUpdatedEvent::NAME => 'onFieldsUpdated', // Novo
            OrderStatusChangedEvent::NAME => 'onStatusChanged', // Novo
            OrderCreatedEvent::NAME      => 'onOrderCreated', // Novo

            //OrderLifecycleEvent::CREATED => 'onOrderCreated',
            //OrderUpdatedEvent::NAME      => 'onOrderUpdated',
            OrderCanceledEvent::NAME     => 'onOrderCanceled',
        ];
    }

/*     public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();

        // Apenas para BookingOrder
        if (!$order instanceof BookingOrder) return;

        // Regra centralizada: Não logamos transições que saem de Rascunho aqui,
        // pois o onOrderCreated cuidará do log inicial de forma personalizada.
        if ($event->getOldStatus() === OrderStatus::DRAFT) {
            return;
        }

        // Verificar de onde veio a mudança de status
        $source = $event->getSource();
        // Verificar se veio do seller ou do gateway de pagamento
        if (in_array($source, [OrderActionSource::SELLER, OrderActionSource::PAYMENT_GATEWAY])) {
            // Notificar o cliente sobre a mudança de status
            $customer = $order->getUser();
            if ($customer) {
                $this->notificationService->notifyUser(
                    $customer->getId(),
                    "Atualização no Pedido #{$order->getId()}",
                    "O status do seu pedido foi atualizado para: " . $event->getNewStatus()->label(),
                    Notification::TYPE_INFO,
                    $this->generateClientLink($order)
                );
            }
        }

        // Notificar o lojista sobre a mudança de status
        if (in_array($source, [OrderActionSource::CUSTOMER, OrderActionSource::PAYMENT_GATEWAY])) {
            $workspace = $order->getSeller();
            if ($workspace) {
                $this->notificationService->notifyWorkspace(
                    $workspace->getId(),
                    "Pedido #{$order->getId()} Atualizado",
                    "O status do pedido foi alterado para: " . $event->getNewStatus()->label(),
                    Notification::TYPE_INFO,
                    $this->generateAdminLink($order)
                );
            }
        }
        

        $log = new OrderChangeLog(
            order: $event->getOrder(),
            field: OrderChangeField::STATUS,
            oldValue: $event->getOldStatus(),
            newValue: $event->getNewStatus(),
            source: $event->getSource(),
            note: $event->getReason() ?? sprintf('Status alterado para %s', $event->getNewStatus()->value)
        );

        $this->em->persist($log);
    } */

    public function onStatusChanged(OrderStatusChangedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;
        if ($event->getOldStatus() === OrderStatus::DRAFT) return;

        $source = $event->getSource();
        $newStatus = $event->getNewStatus();

        // Notificar o Cliente (Ações do Lojista ou Sistema/Pagamento)
        if (in_array($source, [OrderActionSource::SELLER, OrderActionSource::PAYMENT_GATEWAY])) {
            $customer = $order->getUser();
            if ($customer) {
                $content = $this->getClientFriendlyMessage($newStatus, $order);
                $this->notificationService->notifyUser(
                    $customer->getId(),
                    $content['title'],
                    $content['body'],
                    $content['type'],
                    $this->generateClientLink($order)
                );
            }
        }

        // Notificar o Lojista (Ações do Cliente ou Pagamento)
        if (in_array($source, [OrderActionSource::CUSTOMER, OrderActionSource::PAYMENT_GATEWAY])) {
            $workspace = $order->getSeller();
            if ($workspace) {
                $content = $this->getSellerFriendlyMessage($newStatus, $order);
                $this->notificationService->notifyWorkspace(
                    $workspace->getId(),
                    $content['title'],
                    $content['body'],
                    $content['type'],
                    $this->generateAdminLink($order)
                );
            }
        }

        // Persistência do Log (Mantendo o padrão técnico)
        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: $event->getOldStatus(),
            newValue: $newStatus,
            source: $source,
            note: $event->getReason() ?? sprintf('Status alterado para %s', $newStatus->label())
        );

        $this->em->persist($log);
    }

    /**
     * Mensagens casuais para o Cliente final
     */
    private function getClientFriendlyMessage(OrderStatus $status, BookingOrder $order): array
    {
        return match ($status) {
            OrderStatus::CONFIRMED => [
                'title' => 'Tudo certo! 🎉',
                'body' => 'O estabelecimento confirmou seu pedido. Agora é só aguardar o próximo passo.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::PAID => [
                'title' => 'Pagamento recebido! 💳',
                'body' => 'Obrigado! Já identificamos seu pagamento e o pedido #' . $order->getId() . ' seguirá o fluxo.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::PROCESSING => [
                'title' => 'Mãos à obra! 🛠️',
                'body' => 'Seu pedido #' . $order->getId() . ' entrou em produção/preparo agora mesmo.',
                'type' => Notification::TYPE_INFO
            ],
            OrderStatus::READY => [
                'title' => 'Está pronto! 🎁',
                'body' => 'Boas notícias: seu pedido já está prontinho te esperando.',
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::CANCELED => [
                'title' => 'Pedido cancelado 😔',
                'body' => 'Houve um cancelamento no seu pedido. Se tiver dúvidas, chame a gente!',
                'type' => Notification::TYPE_ERROR
            ],
            default => [
                'title' => 'Novidade no pedido!',
                'body' => "Seu pedido mudou para: {$status->label()}.",
                'type' => Notification::TYPE_INFO
            ],
        };
    }

    /**
     * Mensagens informativas para o Lojista (Admin)
     */
    private function getSellerFriendlyMessage(OrderStatus $status, BookingOrder $order): array
    {
        return match ($status) {
            OrderStatus::PAID => [
                'title' => 'Dinheiro no caixa! 💸',
                'body' => "O cliente pagou o pedido #{$order->getId()}. Pode seguir com o atendimento.",
                'type' => Notification::TYPE_SUCCESS
            ],
            OrderStatus::CANCELED => [
                'title' => 'O cliente desistiu 🛑',
                'body' => "O pedido #{$order->getId()} foi cancelado pelo cliente.",
                'type' => Notification::TYPE_WARNING
            ],
            default => [
                'title' => "Status: {$status->label()}",
                'body' => "O pedido #{$order->getId()} teve uma atualização de status.",
                'type' => Notification::TYPE_INFO
            ],
        };
    }

    /**
     * Reage à criação de um pedido: O momento em que o rascunho vira reserva.
     */
    public function onOrderCreated(OrderCreatedEvent $event): void
    {
        $order = $event->getOrder();

        if (!$order instanceof BookingOrder) return;

        // Notificação ao lojista
        $workspace = $order->getSeller();
        if ($workspace) {
            $customerName = $order->getCustomerName() ?? 'Um novo cliente';
            $total = NumberHelper::formatToBRL($order->getTotal());

            $this->notificationService->notifyWorkspace(
                $workspace->getId(),
                "Oba! Nova reserva chegando ✨",
                sprintf(
                    '%s acabou de enviar o Pedido #%d no valor de %s. Vamos dar uma olhada?', 
                    $customerName, 
                    $order->getId(), 
                    $total
                ),
                Notification::TYPE_SUCCESS,
                $this->generateAdminLink($order)
            );
        }
        
        // Log de Nascimento do Pedido
        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: OrderStatus::DRAFT,
            newValue: $order->getStatus(),
            source: OrderActionSource::CUSTOMER,
            note: 'Pedido finalizado e aguardando confirmação do estabelecimento.'
        );

        $this->em->persist($log);
        // O flush() deve ser executado pelo iniciador do dispatcher da ação
    }

    /**
     * Reage à criação de um pedido: Notifica o lojista.
     */
/*     public function onOrderCreated(OrderLifecycleEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $workspace = $order->getSeller();
        if (!$workspace) return;

        $this->notificationService->notifyWorkspace(
            $workspace->getId(),
            sprintf('Novo Pedido #%d', $order->getId()),
            sprintf('Você recebeu uma nova reserva de %s no valor de %s.', 
                $order->getCustomerName() ?? 'um cliente',
                NumberHelper::formatToBRL($order->getTotal())
            ),
            Notification::TYPE_SUCCESS,
            $this->generateAdminLink($order)
        );
    } */

    /**
     * Reage a atualizações manuais: Notifica o cliente sobre mudanças.
     */
/*     public function onOrderUpdated(OrderUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $customer = $order->getUser();
        if (!$customer) return;

        $messages = [];
        
        if ($event->getOldStatus() !== $event->getNewStatus()) {
            $messages[] = "Status: " . $event->getNewStatus()->label();
        }

        if ($event->hasFieldChanged('scheduledAt')) {
            $messages[] = "Novo horário: " . $order->getScheduledAt()?->format('d/m H:i');
        }

        if ($event->hasFieldChanged('deliveryAddressText') || $event->hasFieldChanged('pickupAddressText')) {
            $messages[] = "O local de entrega/retirada foi atualizado.";
        }

        if (empty($messages)) return;

        $this->notificationService->notifyUser(
            $customer->getId(),
            "Atualização no Pedido #{$order->getId()}",
            implode(' | ', $messages),
            Notification::TYPE_INFO,
            $this->generateClientLink($order)
        );
    } */

/**
     * Reage a mudanças nos dados do pedido e registra no histórico (Log).
     */
    public function onFieldsUpdated(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;
        
        foreach ($event->getChangedFields() as $fieldEnum) {
            /** @var OrderChangeField $fieldEnum */
            $newValue = $this->resolveValueByEnum($order, $fieldEnum);
            $note = $this->generateFieldNote($fieldEnum, $newValue);
            
            $log = new OrderChangeLog(
                order: $order,
                field: $fieldEnum,
                oldValue: null, 
                newValue: $newValue,
                source: $event->getSource(),
                note: $note
            );
            $this->em->persist($log);
        }

        // --- NOTIFICAÇÃO AMIGÁVEL AO CLIENTE ---
        $customer = $order->getUser();
        // Só notificamos o cliente se a ação veio do Lojista (Seller)
        if (!$customer || $event->getSource() !== OrderActionSource::SELLER) {
            return;
        }

        $changes = [];
        
        if ($event->hasFieldChanged(OrderChangeField::SCHEDULED_AT_DELIVERY)) {
            $newDate = $order->getScheduledAt()?->format('d/m \à\s H:i');
            $changes[] = "combinamos um novo horário: {$newDate} 🕒";
        }

        if ($event->hasFieldChanged(OrderChangeField::DELIVERY_ADDRESS) || $event->hasFieldChanged(OrderChangeField::PICKUP_ADDRESS)) {
            $changes[] = "houve um ajuste no local do seu pedido 📍";
        }

        if ($event->hasFieldChanged(OrderChangeField::PAYMENT_FLOW)) {
            $changes[] = "o fluxo de pagamento foi atualizado para " . $order->getPaymentFlow()?->getLabel() . " 💳";
        }

        if (empty($changes)) return;

        $title = "Ajuste no seu pedido #{$order->getId()} 📝";
        $body = "Passando para avisar que " . implode(', e ', $changes) . ". Qualquer dúvida, fale conosco!";

        $this->notificationService->notifyUser(
            $customer->getId(),
            $title,
            $body,
            Notification::TYPE_INFO,
            $this->generateClientLink($order)
        );
    }

    /**
     * Gera uma nota descritiva para o log de mudança de campo.
     */
/*     private function generateFieldNote(OrderChangeField $field, ?string $newValue): string
    {
        return match ($field) {
            OrderChangeField::PAYMENT_FLOW => sprintf('Fluxo de pagamento alterado para "%s".', $newValue),
            OrderChangeField::DELIVERY_TYPE => sprintf('Tipo de entrega alterado para "%s".', $newValue),
            OrderChangeField::SCHEDULED_AT_DELIVERY, OrderChangeField::SCHEDULED_AT_PICKUP => sprintf('Horário agendado alterado para "%s".', $newValue),
            OrderChangeField::DELIVERY_ADDRESS => sprintf('Endereço de entrega alterado para "%s".', $newValue),
            OrderChangeField::PICKUP_ADDRESS => sprintf('Local de retirada alterado para "%s".', $newValue),
            default => sprintf('Campo "%s" alterado para "%s".', $field->value, $newValue),
        };
    } */

    /**
     * Gera uma nota amigável para o log interno do sistema.
     */
    private function generateFieldNote(OrderChangeField $field, ?string $newValue): string
    {
        return match ($field) {
            OrderChangeField::PAYMENT_FLOW => "O fluxo de pagamento foi definido como: {$newValue}.",
            
            OrderChangeField::SCHEDULED_AT_DELIVERY, 
            OrderChangeField::SCHEDULED_AT_PICKUP => "O agendamento foi atualizado para o dia {$newValue}.",
            
            OrderChangeField::DELIVERY_ADDRESS => "O endereço de entrega foi alterado para: {$newValue}.",
            
            OrderChangeField::PICKUP_ADDRESS => "O local de retirada foi alterado para: {$newValue}.",
            
            OrderChangeField::DELIVERY_TYPE => "O tipo de recebimento mudou para: {$newValue}.",
            
            //OrderChangeField::STATUS => "O status do pedido avançou para: {$newValue}.",
            
            default => "O campo {$field->label()} foi atualizado para: {$newValue}."
        };
    }

    /**
     * Converte o valor atual do campo na entidade para uma representação em string.
     */
    private function resolveValueByEnum(BookingOrder $order, OrderChangeField $field): ?string
    {
        return match ($field) {
            //OrderChangeField::STATUS => $order->getStatus()?->value,
            
            OrderChangeField::PAYMENT_FLOW => $order->getPaymentFlow()?->getLabel(),
            
            OrderChangeField::DELIVERY_TYPE => $order->getDeliveryType()?->getLabel(),
            
            OrderChangeField::SCHEDULED_AT_DELIVERY, 
            OrderChangeField::SCHEDULED_AT_PICKUP => $order->getScheduledAt()?->format('d/m/Y H:i'),
            
            OrderChangeField::DELIVERY_ADDRESS => $order->getDeliveryAddressText(),
            
            OrderChangeField::PICKUP_ADDRESS => $order->getPickupAddressText(),
            
            //OrderChangeField::COUPON => $order->getCouponCode(), // Caso exista essa propriedade
            
            default => null,
        };
    }


/*     public function onFieldsUpdated(OrderFieldsUpdatedEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        $customer = $order->getUser();
        if (!$customer || $event->getSource() !== OrderActionSource::SELLER) {
            return;
        }

        $changes = [];
        
        // Horário de agendamento
        if ($event->hasFieldChanged('scheduledAt')) {
            $newDate = $order->getScheduledAt()?->format('d/m \à\s H:i');
            $changes[] = "combinamos um novo horário: {$newDate} 🕒";
        }

        // Endereço (Entrega ou Retirada)
        if ($event->hasFieldChanged('deliveryAddressText') || $event->hasFieldChanged('pickupAddressText')) {
            $changes[] = "houve um ajuste no local do seu pedido 📍";
        }

        // PaymentFlow
        if ($event->hasFieldChanged('paymentFlow')) {
            $changes[] = "o método de pagamento foi atualizado 💳";
        }

        if (empty($changes)) return;

        // Montando a mensagem amigável
        $title = "Ajuste no seu pedido #{$order->getId()} 📝";
        $body = "Passando para avisar que " . implode(', e ', $changes) . ". Qualquer dúvida, fale conosco!";

        $this->notificationService->notifyUser(
            $customer->getId(),
            $title,
            $body,
            Notification::TYPE_INFO,
            $this->generateClientLink($order)
        );
    } */

    /**
     * Reage ao cancelamento: Devolve estoque e limpa pendências.
     */
/*     public function onOrderCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        // Regra de Negócio: Devolver itens ao estoque
        $this->orderService->releaseOrderItems($order);

        // Lógica de Reembolso e Notificação ao Lojista
        $workspace = $order->getSeller();
        if ($workspace) {
           
            $hasPaid = $order->hasApprovedPayment();
            if ($hasPaid) {
                // Criar tarefa de reembolso (a ser processada por outro serviço)
            }

            $title = sprintf('Pedido #%d Cancelado', $order->getId());
            $message = sprintf('Motivo: %s.', $event->getReason());

            if ($hasPaid) {
                $message .= ' ATENÇÃO: O pedido já constava como PAGO. Verifique o estorno no painel de pagamentos.';
            }

            // Adicionar log de atividade ao pedido
            $order->addChangeLog(
                new OrderChangeLog(
                    $order,
                    OrderChangeField::STATUS,
                    $order->getStatus(),
                    $event->getPreviousStatus(),
                    sprintf('Motivo: %s', $event->getReason())
                )
            );

            $this->em->persist($order);
            $this->em->flush();

            // Enviar notificação ao lojista
            $this->notificationService->notifyWorkspace(
                $workspace->getId(),
                $title,
                $message,
                $hasPaid ? Notification::TYPE_ERROR : Notification::TYPE_WARNING,
                $this->generateAdminLink($order)
            );
        }
    } */

    public function onOrderCanceled(OrderCanceledEvent $event): void
    {
        $order = $event->getOrder();
        if (!$order instanceof BookingOrder) return;

        // Regra de Negócio: Devolver itens ao estoque
        $this->orderService->releaseOrderItems($order);

        $approvedPayment = $order->getApprovedPayment();
        if ($order->getPaymentFlow()?->isOnline() && $approvedPayment !== null) {
            $this->paymentRefundService->refund($approvedPayment, $event->getReason(), $event->getSource());
        }

        $source = $event->getSource();
        $customer = $order->getUser();

        // Se o lojista cancelou (ex: falta de estoque)
        if ($source === OrderActionSource::SELLER && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Puxa, uma notícia não tão boa 😕",
                "Seu pedido #{$order->getId()} precisou ser cancelado pelo estabelecimento. Motivo: {$event->getReason()}",
                Notification::TYPE_ERROR,
                $this->generateClientLink($order)
            );
        }

        // Se o sistema cancelou (ex: Pix expirou)
        if ($source === OrderActionSource::PAYMENT_GATEWAY && $customer) {
            $this->notificationService->notifyUser(
                $customer->getId(),
                "Tempo esgotado! ⏳",
                "O pagamento do seu pedido #{$order->getId()} não foi identificado a tempo e ele foi cancelado automaticamente.",
                Notification::TYPE_WARNING,
                $this->generateClientLink($order)
            );
        }

        // Log detalhado com Source
        $log = new OrderChangeLog(
            order: $order,
            field: OrderChangeField::STATUS,
            oldValue: $event->getPreviousStatus(),
            newValue: OrderStatus::CANCELED,
            source: $source,
            note: $event->getReason()
        );
        $this->em->persist($log);
    }

    private function generateClientLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getClientDetailRoute(), ['id' => $order->getId()]);
    }

    private function generateAdminLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getManagerDetailRoute(), ['id' => $order->getId()]);
    }
}