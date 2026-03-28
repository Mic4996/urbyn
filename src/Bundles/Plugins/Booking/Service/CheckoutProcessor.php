<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\OrderCheckoutDto;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Entity\OrderItem;
use App\Bundles\Plugins\Booking\Entity\ShoppingList;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCreatedEvent;
use App\Exception\UserFacingException;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class CheckoutProcessor
{
    public function __construct(
        private readonly SchedulerService $schedulerService,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    public function process(ShoppingList $cart, OrderCheckoutDto $dto, array $dayOptions): BookingOrder
    {
        return $this->em->wrapInTransaction(function() use ($cart, $dto, $dayOptions) {
            try {
                $order = new BookingOrder();
                $user = $cart->getCustomer();
                $iden = $user->getIdentification();

                // VALIDAÇÃO DE IDENTIDADE (Security Guard)
                // Se o método de pagamento escolhido for ONLINE e o usuário não puder transacionar
                if ($dto->getPaymentMethod()->isOnline() && (!$iden || !$iden->canTransact())) {
                    throw new UserFacingException(
                        "Acesso negado: Para utilizar pagamentos online, sua conta precisa estar verificada. " .
                        "Por favor, complete sua identificação no perfil."
                    );
                }
                
                $catalog = $cart->getBooking()->getCatalog();

                $deliveryType = $dto->getDeliveryType();
                $booking = $cart->getBooking();

                $logisticFee = 0;
                if ($deliveryType === DeliveryType::DELIVERY) {
                    $logisticFee = $booking->getDeliveryFeeCents();
                } elseif ($deliveryType === DeliveryType::PICKUP) {
                    $logisticFee = $booking->getPickupFeeCents();
                }

                // Status inicial do pedido
                $order->setStatus(OrderStatus::AWAITING_CONFIRMATION);

                // Identidade e Origem
                $order->setUser($user);
                $order->setCatalog($catalog);
                $order->setSeller($cart->getBooking()->getWorkspace());
                $order->setSellerName($cart->getBooking()->getWorkspace()->getName());
                
                // Snapshots do Cliente (Dados imutáveis para o histórico)
                $order->setCustomerName($user->getFullName());
                $order->setCustomerEmail($user->getEmail());
                $order->setCustomerPhone($user->getPhone());
                
                // Detalhes da Operação
                $order->setDeliveryType($dto->getDeliveryType());
                $order->setPaymentFlow($dto->getPaymentFlow());
                $order->setPaymentMethod($dto->getPaymentMethod());
                $order->setNotes($dto->getNotes());
                
                // Endereço (Snapshot se for entrega)
                if ($dto->getDeliveryType()->isDelivery() && $dto->getUserDeliveryAddress()) {
                    $order->setDeliveryAddressText($dto->getUserDeliveryAddress()->getFormattedAddress());
                }

                // Endereço (Snapshot se for retirada)
                if ($dto->getDeliveryType()->isPickup() && $dto->getPickupLocation()) {
                    $order->setPickupAddressText($dto->getPickupLocation()->getFormattedAddress());
                }

                $selectedDay = null;
                // Define qual dia buscar: ou o agendado ou o "hoje" (primeira opção do array)
                $targetDay = $dto->getSchedule()->isScheduled() 
                    ? $dto->getScheduledDay() 
                    : (new \DateTime())->format('Y-m-d');

                foreach ($dayOptions as $dayOption) {
                    if ($dayOption->getDate() === $targetDay) {
                        $selectedDay = $dayOption;
                        break;
                    }
                }
                
                if (!$selectedDay) {
                    throw new UserFacingException("A data selecionada não é válida para este estabelecimento.");
                }

                // --- VALIDAÇÃO DE MÉTODO DE PAGAMENTO ---
                $this->validatePaymentAvailability($dto, $selectedDay);

                if ($dto->getSchedule()->isScheduled()) {

                    $maxPerSlot = $booking->getMaxOrdersPerSlot();
                    
                    // Converte a string do dia vinda do DTO em objeto DateTime
                    $targetDate = new \DateTimeImmutable($dto->getScheduledDay());

                    // BUSCA REAL-TIME: Alguém ocupou a última vaga enquanto eu preenchia o form
                    $overloadedSlots = $this->schedulerService->getOverloadedSlotsForDay(
                        $cart->getBooking()->getWorkspace(),
                        $maxPerSlot,
                        $targetDate
                    );

                    $attemptedSlot = "{$dto->getScheduledDay()}|{$dto->getScheduledHour()}";

                    if (in_array($attemptedSlot, $overloadedSlots)) {
                        throw new UserFacingException(
                            "Puxa, este horário ({$dto->getScheduledHour()}) acabou de esgotar. " .
                            "Por favor, selecione outro horário disponível."
                        );
                    }

                    // Pegar a lista de horas permitidas baseada no tipo de entrega
                    $allowedHours = [];
                    if ($selectedDay) {
                        $allowedHours = ($dto->getDeliveryType() === DeliveryType::PICKUP)
                            ? $selectedDay->getPickupHours()
                            : $selectedDay->getDeliveryHours();
                    }

                    // Confrontar o que veio no POST com a lista oficial
                    if (!in_array($dto->getScheduledHour(), $allowedHours)) {
                        throw new UserFacingException("O horário selecionado é inválido para este dia.");
                    }

                    $parts = explode('-', $dto->getScheduledHour());
                    $scheduledAt = new \DateTime($dto->getScheduledDay() . ' ' . trim($parts[0]));
                    $scheduledEndAt = new \DateTime($dto->getScheduledDay() . ' ' . trim($parts[1]));
                    
                    $order->setScheduledAt($scheduledAt)
                          ->setScheduledEndAt($scheduledEndAt)
                          ->setScheduleType(ScheduleType::SCHEDULED);
                    
                } else {
                    // IMMEDIATE:
                    // Recalculamos o tempo estimado exato para AGORA baseado no tipo de entrega escolhido
                    $estimatedTime = $this->schedulerService->calculateScheduledTime(
                        $cart->getBooking()->getWorkspace(), // O perfil do lojista
                        $dto->getDeliveryType(),             // Delivery ou Pickup
                        $cart->getBooking(),                 // A entidade Booking
                        true                                 // flag para cálculo imediato (ASAP)
                    );
                    $order->setScheduledAt($estimatedTime)
                          ->setScheduledEndAt(null)
                          ->setScheduleType(ScheduleType::IMMEDIATE);
                }

                // Conversão de Itens
                foreach ($cart->getItems() as $cartItem) {
                    $orderItem = new OrderItem();
                    $orderItem->setItem($cartItem->getItem());
                    $orderItem->setQuantity($cartItem->getQuantity());
                    $orderItem->setUnitPriceCents($cartItem->getEffectiveUnitPrice());
                    $orderItem->setItemColor($cartItem->getItemColor());
                    $orderItem->setItemSize($cartItem->getItemSize());
                    
                    $order->addItem($orderItem);
                }

                // Financeiro (Centavos)
                $order->setSubtotalCents($cart->getSubtotal());
                $order->setShippingFeeCents($logisticFee);
                $order->setTotalCents($order->getSubtotalCents() + $order->getShippingFeeCents());

                if ($dto->getSchedule()->isImmediate()) {
                    if (!$this->schedulerService->isBusinessOpenAt($cart->getBooking()->getWorkspace(), $order->getScheduledAt())) {
                        throw new UserFacingException("O estabelecimento acabou de fechar e não aceita mais pedidos imediatos.");
                    }
                }

                $this->em->persist($order);
                
                // Remover a lista de compras
                $this->em->remove($cart);
                $this->em->flush();

                // Notifica que um novo pedido "nasceu" (Gatilhos de comunicação/notificação)
                $this->eventDispatcher->dispatch(
                    new OrderCreatedEvent($order),
                    OrderCreatedEvent::NAME
                );

                $this->logger->info('Checkout Booking finalizado.', ['order_id' => $order->getId()]);

                return $order;

            } catch (\Exception $e) {
                $this->logger->error('Erro no processamento do checkout: ' . $e->getMessage());
                throw $e;
            }
        });
    }

    /**
     * Valida se o método de pagamento é compatível com o tempo de entrega/retirada.
     */
    private function validatePaymentAvailability(OrderCheckoutDto $dto, DayOption $selectedDay): void
    {
        $paymentMethod = $dto->getPaymentMethod(); // Objeto PaymentMethod (do seu Enum ou Entity)
        $paymentKey = $paymentMethod->value; // Supondo que retorne 'pix', 'ticket', 'cash', etc.

        if ($paymentMethod->isOnline()) {
            $allowedOnline = $selectedDay->getOnlinePayments(); // ['pix', 'credit_card', 'ticket']
            if (!in_array($paymentKey, $allowedOnline)) {
                throw new UserFacingException(
                    "O pagamento online via " . $paymentMethod->getLabel() . " não está disponível para o dia selecionado."
                );
            }
        } else {
            $allowedLocal = $selectedDay->getLocalPayments(); // ['cash', 'card_pos', 'pix_delivery']
            if (!in_array($paymentKey, $allowedLocal)) {
                throw new UserFacingException(
                    "O pagamento na entrega via " . $paymentMethod->getLabel() . " não está disponível para o dia selecionado."
                );
            }
        }
    }
}