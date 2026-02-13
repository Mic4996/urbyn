<?php

namespace App\Service;

use App\Bundles\Core\Entity\Order\OrderAdjustment;
use App\Bundles\Core\Entity\Workspace\Address;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Core\Enum\Order\AdjustmentType;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\Core\Exception\Order\OrderTransitionException;
use App\Bundles\Core\Exception\Order\PaymentRequiredException;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\UserAddress;
use App\Enum\ActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Exception\UserFacingException;
use App\Helper\NumberHelper;
use App\Service\Order\OrderStatusTransitionManager;
use DateTimeInterface;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class AbstractOrderService
{
    public function __construct(
        private readonly OrderStatusTransitionManager $orderStatusTransitionManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly PaymentService $paymentService,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Remove um ajuste de um pedido e atualiza o histórico/total.
     */
    public function removeAdjustment(AbstractOrder $order, OrderAdjustment $adjustment): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $adjustment) {
            if ($adjustment->getOrder() !== $order) {
                throw new \InvalidArgumentException("Ajuste não pertence a este pedido.");
            }

            // Capturamos o total antigo antes da remoção
            $oldTotal = $order->getTotalCents();
            $prefix = $adjustment->getType() === AdjustmentType::ADD ? 'Acréscimo' : 'Desconto';
            $amountFormatted = NumberHelper::formatToBRL($adjustment->getAmount() / 100);

            // Remoção e Recálculo
            $order->getAdjustments()->removeElement($adjustment);
            $em->remove($adjustment);
            //$order->refreshTotalCents();
            
            // Nota Rica: mostra o impacto no total do pedido
            $note = sprintf(
                "%s de %s removido (%s). Total: %s -> %s",
                $prefix,
                $amountFormatted,
                $adjustment->getDescription(),
                NumberHelper::formatToBRL($oldTotal / 100),
                NumberHelper::formatToBRL($order->getTotalCents() / 100)
            );

            $this->eventDispatcher->dispatch(
                new OrderFieldsUpdatedEvent(
                    $order, 
                    [OrderChangeField::ADJUSTMENTS], 
                    ActionSource::SELLER,
                    $note
                ),
                OrderFieldsUpdatedEvent::NAME
            );
        });
    }

    public function addAdjustment(AbstractOrder $order, OrderAdjustment $adjustment): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $adjustment) {
            // Estado anterior
            $oldTotal = $order->getTotalCents();

            // Aplicação
            $order->addAdjustment($adjustment);
            //$order->refreshTotalCents();
            $em->persist($adjustment);

            // Nota Rica
            $prefix = $adjustment->getType() === AdjustmentType::ADD ? 'Acréscimo' : 'Desconto';
            $amountFormatted = NumberHelper::formatToBRL($adjustment->getAmount() / 100);

            $note = sprintf(
                "%s de %s aplicado (%s). Total: %s -> %s",
                $prefix,
                $amountFormatted,
                $adjustment->getDescription(),
                NumberHelper::formatToBRL($oldTotal / 100),
                NumberHelper::formatToBRL($order->getTotalCents() / 100)
            );

            $this->eventDispatcher->dispatch(
                new OrderFieldsUpdatedEvent(
                    $order, 
                    [OrderChangeField::ADJUSTMENTS], 
                    ActionSource::SELLER,
                    $note
                ),
                OrderFieldsUpdatedEvent::NAME
            );
        });
    }

    public function updateSchedule(
        AbstractOrder $order,
        ScheduleType $scheduleType,
        ?string $scheduledDay,
        ?string $scheduledHour,
        array $dayOptions = [],
        ?DateTimeInterface $estimatedTime = null
    ): void {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use (
            $order, $scheduleType, $scheduledDay, $scheduledHour, $dayOptions, $estimatedTime
        ) {
            // Capturar o estado técnico e descritivo antes da mudança
            $oldScheduleDesc = $this->formatScheduleDescription($order);
            $oldScheduledAt = $order->getScheduledAt();
            $oldType = $order->getScheduleType();

            // Aplicar as mudanças
            if ($scheduleType->isScheduled()) {
                $this->applyScheduledTime($order, $dayOptions, $scheduledDay, $scheduledHour);
            } else {
                $this->applyImmediateTime($order, $estimatedTime);
            }

            // Verificar se houve mudança real (comparando data/hora e tipo)
            // Usamos format para comparação de objetos DateTime
            $hasChanged = $oldType !== $order->getScheduleType() || 
                          $oldScheduledAt?->format('Y-m-d H:i') !== $order->getScheduledAt()?->format('Y-m-d H:i');

            if (!$hasChanged) {
                return;
            }

            // Gerar a nota rica
            $newScheduleDesc = $this->formatScheduleDescription($order);
            $changeNote = sprintf("Agendamento atualizado: de [%s] para [%s].", $oldScheduleDesc, $newScheduleDesc);

            $em->persist($order);
            
            $this->eventDispatcher->dispatch(
                new OrderFieldsUpdatedEvent(
                    $order, 
                    [OrderChangeField::SCHEDULE], 
                    ActionSource::SELLER,
                    $changeNote
                ),
                OrderFieldsUpdatedEvent::NAME
            );
        });
    }

    /**
     * Formatação rica para o Log
     */
    private function formatScheduleDescription(AbstractOrder $order): string
    {
        $at = $order->getScheduledAt();
        $type = $order->getScheduleType();

        if (!$at) {
            return "Não definido";
        }

        if ($type === ScheduleType::IMMEDIATE) {
            return "Imediato (Previsão: " . $at->format('H:i') . ")";
        }

        $date = $at->format('d/m');
        $start = $at->format('H:i');
        $end = $order->getScheduledEndAt() ? $order->getScheduledEndAt()->format('H:i') : '??:??';

        return sprintf("%s às %s-%s", $date, $start, $end);
    }

    /**
     * Lógica isolada para Agendamento Manual
     */
    private function applyScheduledTime(AbstractOrder $order, array $dayOptions, ?string $day, ?string $hourRange): void 
    {
        if (!$day || !$hourRange) {
            throw new UserFacingException("Dia e horário são obrigatórios para agendamento.");
        }

        // Localizar o DayOption
        $selectedDay = null;
        foreach ($dayOptions as $dayOption) {
            if ($dayOption->getDate() === $day) {
                $selectedDay = $dayOption;
                break;
            }
        }

        if (!$selectedDay) {
            throw new UserFacingException("A data selecionada não é válida para este estabelecimento.");
        }

        // Unificamos as horas para validar sem depender do DeliveryType
        $allowedHours = array_unique(array_merge(
            $selectedDay->getPickupHours(),
            $selectedDay->getDeliveryHours()
        ));

        if (!in_array($hourRange, $allowedHours, true)) {
            throw new UserFacingException("O horário selecionado não está mais disponível.");
        }

        // Parse das horas (Ex: "09:00 - 11:00")
        $parts = explode('-', $hourRange);
        $start = new \DateTime($day . ' ' . trim($parts[0]));
        $end   = new \DateTime($day . ' ' . trim($parts[1]));

        $order->setScheduleType(ScheduleType::SCHEDULED)
            ->setScheduledAt($start)
            ->setScheduledEndAt($end);
    }

    /**
     * Lógica isolada para Entrega Imediata
     */
    private function applyImmediateTime(AbstractOrder $order, ?DateTimeInterface $estimatedTime): void 
    {
        // Se não houver um tempo estimado (ex: vindo de uma política de entrega), usamos o agora
        $startAt = $estimatedTime ?? new \DateTimeImmutable();
        
        // Mantemos a regra dos 30 minutos para visibilidade no painel (janela visual)
        $endAt = (clone $startAt)->modify('+30 minutes');

        $order->setScheduleType(ScheduleType::IMMEDIATE)
            ->setScheduledAt($startAt)
            ->setScheduledEndAt($endAt);
    }

    public function updateLogistics(
        AbstractOrder $order, 
        ?DeliveryType $deliveryType, 
        ?Address $pickupAddress, 
        ?UserAddress $userDeliveryAddress,
        int $deliveryFee = 0,
        int $pickupFee = 0
    ): void {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use (
            $order, $deliveryType, $pickupAddress, $userDeliveryAddress, $deliveryFee, $pickupFee) {

            // Validações de Segurança
            $payment = $order->getPayment();
            $hasActivePayment = $this->paymentService->isValidPayment($payment);
            
            if ($order->hasApprovedPayment() || ($hasActivePayment && !$order->getPaymentFlow()->isOnDelivery())) {
                throw new \LogicException("Não é possível alterar a logística de um pedido com pagamento ativo ou aprovado.");
            }

            if (!$deliveryType) {
                throw new \LogicException("O tipo de logística é obrigatório.");
            }

            // Rastreamento de Mudanças para a Nota Rica
            $logParts = [];
            $oldType = $order->getDeliveryType();
            $newShippingFee = $deliveryType->isPickup() ? $pickupFee : $deliveryFee;

            // Detectar mudança de tipo
            if ($oldType !== $deliveryType) {
                $logParts[] = sprintf("Tipo: de %s para %s", 
                    $oldType?->getLabel() ?? 'Não definido', 
                    $deliveryType->getLabel()
                );
            }

            // Processar Endereços e detectar mudanças
            if ($deliveryType->isPickup()) {
                if (!$pickupAddress) throw new \LogicException("Selecione um local de retirada.");
                
                $newAddressText = $pickupAddress->getFormattedAddress();
                if ($order->getPickupAddressText() !== $newAddressText) {
                    $logParts[] = "Local de retirada alterado";
                }

                $order->setPickupAddressText($newAddressText);
                $order->setDeliveryAddressText(null);
            } else {
                if (!$userDeliveryAddress) throw new \LogicException("Selecione um endereço de entrega.");
                
                $newAddressText = $userDeliveryAddress->getFormattedAddress();
                if ($order->getDeliveryAddressText() !== $newAddressText) {
                    $logParts[] = "Endereço de entrega alterado";
                }

                $order->setDeliveryAddressText($newAddressText);
                $order->setPickupAddressText(null);
            }

            // Processar Taxas Financeiras
            if ($order->getShippingFeeCents() !== $newShippingFee) {
                $logParts[] = sprintf("Taxa: de %s para %s",
                    NumberHelper::formatToBRL($order->getShippingFeeCents() / 100),
                    NumberHelper::formatToBRL($newShippingFee / 100)
                );
                
                $order->setShippingFeeCents($newShippingFee);
                $order->setTotalCents($order->getSubtotalCents() + $newShippingFee);
            }

            // Finalização
            if (empty($logParts)) {
                return; // Nada mudou de fato
            }

            $order->setDeliveryType($deliveryType);
            
            try {
                $em->persist($order);
                
                // Nota consolidada para um único registro de log
                $finalNote = "Logística atualizada: " . implode(' | ', $logParts);

                $this->eventDispatcher->dispatch(
                    new OrderFieldsUpdatedEvent(
                        $order, 
                        [OrderChangeField::LOGISTICS],
                        ActionSource::SELLER,
                        $finalNote
                    ),
                    OrderFieldsUpdatedEvent::NAME
                );
            } catch (\Exception $e) {
                throw new \LogicException("Erro ao processar a atualização da logística: " . $e->getMessage());
            }
        });
    }

     /**
     * Atualiza o fluxo e o método de pagamento de um pedido usando Enums.
     */
    public function updatePaymentFlow(
        ?PaymentFlow $newFlow, 
        ?PaymentMethod $onlineMethod, 
        ?PaymentMethod $localMethod, 
        AbstractOrder $order
    ): void {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($newFlow, $onlineMethod, $localMethod, $order) {
            
            if (!$newFlow) {
                throw new \LogicException("O fluxo de pagamento é obrigatório.");
            }

            $newMethod = ($newFlow === PaymentFlow::ONLINE) ? $onlineMethod : $localMethod;
            if (!$newMethod) {
                $flowLabel = ($newFlow === PaymentFlow::ONLINE) ? 'Online' : 'no Local';
                throw new \LogicException("É necessário selecionar um método para o fluxo {$flowLabel}.");
            }

            if ($order->getPaymentFlow() === PaymentFlow::ONLINE && $order->hasApprovedPayment()) {
                throw new \LogicException('Este pedido já possui uma transação financeira concluída e não pode ser alterado.');
            }

            $changedFields = [];
            $notes = [];

            // LÓGICA DE PRIORIDADE:
            // Se o fluxo mudou, registramos apenas PAYMENT_FLOW, mas a nota descreve tudo.
            if ($order->getPaymentFlow() !== $newFlow) {
                $changedFields[] = OrderChangeField::PAYMENT_FLOW;
                $notes[] = sprintf("Fluxo: de %s para %s", 
                    $order->getPaymentFlow()?->getLabel() ?? 'Nenhum', 
                    $newFlow->getLabel()
                );
                
                // Se o método também mudou, apenas adicionamos na nota, sem disparar outro evento de campo
                if ($order->getPaymentMethod() !== $newMethod) {
                    $notes[] = sprintf("Método: de %s para %s", 
                        $order->getPaymentMethod()?->getLabel() ?? 'Nenhum', 
                        $newMethod->getLabel()
                    );
                }
            } 
            // Se o fluxo é o mesmo, mas o método mudou (ex: trocou de Pix para Cartão, ambos Online)
            elseif ($order->getPaymentMethod() !== $newMethod) {
                $changedFields[] = OrderChangeField::PAYMENT_METHOD;
                $notes[] = sprintf("Método: de %s para %s", 
                    $order->getPaymentMethod()?->getLabel() ?? 'Nenhum', 
                    $newMethod->getLabel()
                );
            }

            if (empty($changedFields)) {
                return;
            }

            $order->setPaymentFlow($newFlow);
            $order->setPaymentMethod($newMethod);

            try {
                $em->persist($order);
                
                // Nota consolidada para um único registro de log
                $finalNote = "Atualização de pagamento: " . implode(' | ', $notes);

                $this->eventDispatcher->dispatch(
                    new OrderFieldsUpdatedEvent(
                        $order, 
                        $changedFields, 
                        ActionSource::SELLER,
                        $finalNote
                    ),
                    OrderFieldsUpdatedEvent::NAME
                );
            } catch (\Exception $e) {
                throw new \LogicException("Erro ao processar a atualização do pagamento: " . $e->getMessage());
            }
        });
    }
    
    public function updateStatus(AbstractOrder $order, OrderStatus $targetStatus, ActionSource $source): bool 
    {
        if (!$this->orderStatusTransitionManager->canTransition($order, $order->getStatus(), $targetStatus, $source)) {
            throw new OrderTransitionException("A transição de {$order->getStatus()->value} para {$targetStatus->value} não é permitida para esta origem.");
        }

        if ($targetStatus === OrderStatus::PAID) {
            $lastPayment = $order->getPayment();
            
            if (!$lastPayment) {
                throw new PaymentRequiredException("Nenhum pagamento foi iniciado para este pedido.");
            }

            if (!$lastPayment->getStatus()->isPaid()) {
                $newPaymentStatus = $this->paymentService->syncWithGateway($lastPayment);
                
                if (!$newPaymentStatus->isPaid()) {
                    throw new PaymentRequiredException("O pagamento ainda não foi confirmado pelo gateway (Status: {$newPaymentStatus->value}).");
                }
                return true; 
            }
        }
        
        return $this->em->wrapInTransaction(function() use ($order, $targetStatus, $source) {
            $success = $this->orderStatusTransitionManager->transition(
                $order,
                $targetStatus,
                $source
            );

            if ($success) {
                $this->logger->info("[OrderService] Pedido #{$order->getId()} movido para {$targetStatus->value} por {$source->value}");
            }

            return $success;
        });
    }

    /**
     * Cancela um pedido a pedido
     */
    public function cancel(AbstractOrder $order, string $reason, ActionSource $source): void
    {
        $this->em->wrapInTransaction(function() use ($order, $reason, $source) {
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
}
