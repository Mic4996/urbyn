<?php

namespace App\Bundles\OrderBundle\Service;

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
use App\Bundles\OrderBundle\Event\OrderPaymentAttemptFailedEvent;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\UserAddress;
use App\Enum\ActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Event\Order\OrderCanceledEvent;
use App\Event\Order\OrderFieldsUpdatedEvent;
use App\Exception\UserFacingException;
use App\Helper\NumberHelper;
use App\Bundles\OrderBundle\Service\OrderStatusTransitionManager;
use App\Bundles\PaymentBundle\Config\PaymentBundleGlobalConfig;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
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
        private readonly PaymentBundleGlobalConfig $globalConfig,
        private readonly PaymentRepository $paymentRepository,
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

            $oldTotal = $order->getTotalWithAdjustments();
            $isAdd = $adjustment->getType() === AdjustmentType::ADD;
            
            // Lógica Matemática: 
            // Se era acréscimo e removi -> subtrai do total.
            // Se era desconto e removi -> soma de volta ao total.
            $amountFinal = $isAdd 
                ? $oldTotal - $adjustment->getAmount() 
                : $oldTotal + $adjustment->getAmount();

            $prefix = $isAdd ? 'Acréscimo' : 'Desconto';
            $amountFormatted = NumberHelper::formatToBRL($adjustment->getAmount() / 100);

            // Processo de remoção
            $order->getAdjustments()->removeElement($adjustment);
            $em->remove($adjustment);
            
            $note = sprintf(
                "%s de %s removido (%s). Total: %s -> %s",
                $prefix,
                $amountFormatted,
                $adjustment->getDescription(),
                NumberHelper::formatToBRL($oldTotal / 100),
                NumberHelper::formatToBRL($amountFinal / 100)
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

    /**
     * Adiciona um ajuste de um pedido e atualiza o histórico/total.
     */
    public function addAdjustment(AbstractOrder $order, OrderAdjustment $adjustment): void
    {
        if (!$order->getStatus()->isAwaitingConfirmation()) {
            throw new \LogicException("Só é possível adicionar ajustes enquanto o pedido está aguardando confirmação.");
        }
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order, $adjustment) {
            $oldTotal = $order->getTotalWithAdjustments();
            $isAdd = $adjustment->getType() === AdjustmentType::ADD;

            // Aplicação no objeto
            $order->addAdjustment($adjustment);
            $em->persist($adjustment);

            // Cálculo para a nota:
            // Acréscimo -> soma | Desconto -> subtrai
            $amountFinal = $isAdd 
                ? $oldTotal + $adjustment->getAmount() 
                : $oldTotal - $adjustment->getAmount();

            if ($order->getPaymentFlow()->isOnline()) {
                $minOnline = $this->globalConfig->getMinOrderValueCents();
                if ($amountFinal < $minOnline) {
                    throw new \LogicException(sprintf(
                        "Para pagamentos online, o valor mínimo do pedido deve ser %s. Não e possível aplicar este ajuste.",
                        NumberHelper::formatToBRL($minOnline / 100)
                    ));
                }
            }

            if ($order->getPaymentFlow()->isOnDelivery()) {
                $minDelivery = 100; // 1 real em centavos
                if ($amountFinal < $minDelivery) {
                    throw new \LogicException("Para pagamentos na entrega, o valor mínimo do pedido deve ser R$ 1,00. Não e possível aplicar este ajuste.");
                }
            }

            $prefix = $isAdd ? 'Acréscimo' : 'Desconto';
            $amountFormatted = NumberHelper::formatToBRL($adjustment->getAmount() / 100);

            $note = sprintf(
                "%s de %s aplicado (%s). Total: %s -> %s",
                $prefix,
                $amountFormatted,
                $adjustment->getDescription(),
                NumberHelper::formatToBRL($oldTotal / 100),
                NumberHelper::formatToBRL($amountFinal / 100)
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
            $payment = $this->getLatestPayment($order);
            $hasActivePayment = $this->paymentService->isValidPayment($payment);
            
            if ($this->hasApprovedPayment($order) || ($hasActivePayment && !$order->getPaymentFlow()->isOnDelivery())) {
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
                throw new \LogicException("Erro ao processar a atualização da logística.");
            }
        });
    }

     /**
     * Atualiza o método de pagamento de um pedido usando Enums.
     */
    public function updatePaymentMethod( 
        PaymentMethod $paymentMethod, 
        AbstractOrder $order,
        ActionSource $source
    ): void {

        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($paymentMethod, $order, $source) {
            
            if ($order->getPaymentMethod()->isOnline() && $this->hasApprovedPayment($order)) {
                throw new \LogicException('Este pedido já possui uma transação financeira concluída e não pode ser alterado.');
            }

            $changedFields = [];
            $notes = [];

            // LÓGICA DE PRIORIDADE:
            if ($order->getPaymentMethod() !== $paymentMethod) {
                $changedFields[] = OrderChangeField::PAYMENT_METHOD;
                $notes[] = sprintf("Método: de %s para %s", 
                    $order->getPaymentMethod()?->getLabel() ?? 'Nenhum', 
                    $paymentMethod->getLabel()
                );
            }

            if (empty($changedFields)) {
                return;
            }

            $lastPaymentMethod = $order->getPaymentMethod();

            $order->setPaymentFlow($paymentMethod->isOnline() ? PaymentFlow::ONLINE : PaymentFlow::ON_DELIVERY);
            $order->setPaymentMethod($paymentMethod);

            try {

                if ($paymentMethod->isPhysical() && $lastPaymentMethod->isOnline() && $order->getStatus() === OrderStatus::AWAITING_PAYMENT) {
                    // Enviar pedido automaticamente para produção, já que não depende mais de pagamento online.
                    $isValidTransition = $this->orderStatusTransitionManager->transition(
                        $order,
                        OrderStatus::PROCESSING,
                        ActionSource::SYSTEM
                    );

                    if (!$isValidTransition) {
                        throw new \LogicException("Não foi possível avançar o pedido para PROCESSING após mudança para pagamento físico.");
                    }
                }

                if ($paymentMethod->isOnline() && $lastPaymentMethod->isPhysical() && $order->getStatus() === OrderStatus::CONFIRMED) {
                    // Reverter para AWAITING_PAYMENT, já que agora depende de pagamento online.
                    $isValidTransition = $this->orderStatusTransitionManager->transition(
                        $order,
                        OrderStatus::AWAITING_PAYMENT,
                        ActionSource::SYSTEM
                    );

                    if (!$isValidTransition) {
                        throw new \LogicException("Não foi possível reverter o pedido para AWAITING_PAYMENT após mudança para pagamento online.");
                    }
                }

                $em->persist($order);

                // Nota consolidada para um único registro de log
                $finalNote = "Atualização de pagamento: " . implode(' | ', $notes);

                $this->eventDispatcher->dispatch(
                    new OrderFieldsUpdatedEvent(
                        $order, 
                        $changedFields, 
                        $source,
                        $finalNote
                    ),
                    OrderFieldsUpdatedEvent::NAME
                );
            } catch (\Exception $e) {
                throw new \LogicException("Erro ao processar a atualização do pagamento: " . $e->getMessage());
            }
        });

    }
    
/*     public function updateStatus(AbstractOrder $order, OrderStatus $targetStatus, ActionSource $source): bool 
    {
        if (!$this->orderStatusTransitionManager->canTransition($order, $order->getStatus(), $targetStatus, $source)) {
            throw new OrderTransitionException("A transição de {$order->getStatus()->value} para {$targetStatus->value} não é permitida para esta origem.");
        }

        if ($targetStatus === OrderStatus::PAID) {
            $lastPayment = $this->getLatestPayment($order);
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

        if ($targetStatus === OrderStatus::CONFIRMED) {
            if (!$order->getConfirmedAt()) {
                $order->setConfirmedAt(new \DateTime());
            }
        }

        if ($targetStatus === OrderStatus::COMPLETED) {
            if (!$order->getCompletedAt()) {
                $order->setCompletedAt(new \DateTime());
            }
        }
        
        return $this->em->wrapInTransaction(function() use ($order, $targetStatus, $source) {

            // Cancelamento não dispara eventos de transição.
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
    } */

    public function updateStatus(AbstractOrder $order, OrderStatus $targetStatus, ActionSource $source): bool 
    {
        // Validação Prévia (Fail Fast)
        if (!$this->orderStatusTransitionManager->canTransition($order, $order->getStatus(), $targetStatus, $source)) {
            throw new OrderTransitionException("A transição de {$order->getStatus()->value} para {$targetStatus->value} não é permitida.");
        }

        // Validação de Pagamento 
        if ($targetStatus === OrderStatus::PAID) {
            $lastPayment = $this->getLatestPayment($order);
            if (!$lastPayment) {
                throw new PaymentRequiredException("Nenhum pagamento foi iniciado.");
            }

            if (!$lastPayment->getStatus()->isPaid()) {
                $newPaymentStatus = $this->paymentService->syncWithGateway($lastPayment);
                if (!$newPaymentStatus->isPaid()) {
                    throw new PaymentRequiredException("Pagamento não confirmado pelo gateway.");
                }
                // Se o sync confirmou o pagamento, o fluxo segue para a transação abaixo
            }
        }

        // Transação Atômica 
        return $this->em->wrapInTransaction(function() use ($order, $targetStatus, $source) {
            
            // Definir timestamps DENTRO da transação
            if ($targetStatus === OrderStatus::CONFIRMED && !$order->getConfirmedAt()) {
                $order->setConfirmedAt(new \DateTime());
            }

            if ($targetStatus === OrderStatus::COMPLETED && !$order->getCompletedAt()) {
                $order->setCompletedAt(new \DateTime());
            }

            // A transição dispara o log e os eventos automáticos 
            $success = $this->orderStatusTransitionManager->transition(
                $order,
                $targetStatus,
                $source
            );

            if ($success) {
                $this->logger->info("[OrderService] Pedido #{$order->getId()} movido para {$targetStatus->value}");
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

            // Cancelamento não dispara eventos de transição.
            $success = $this->orderStatusTransitionManager->transition(
                $order,
                OrderStatus::CANCELED,
                $source
            );

            if (!$success) {
                throw new \LogicException('Não foi possível cancelar o pedido: Transição inválida.');
            }
            
            $payment = $this->getLatestPayment($order);
            if ($payment) {
                $this->paymentService->requestRefund(
                    $payment,
                    $source,
                    $reason
                );
            }

            // Dispara o evento (O Subscriber de Log e Notificação rodará aqui dentro)
            $this->eventDispatcher->dispatch(
                new OrderCanceledEvent(
                    $order, 
                    $previousStatus, 
                    $source,
                    $reason
                ),
                OrderCanceledEvent::NAME
            );
        });
    }

    /**
     * Verifica se o pedido tem algum pagamento aprovado, usado para regras de bloqueio em edições.
     */
    public function hasApprovedPayment(AbstractOrder $order): bool
    {
        $payments = $this->paymentRepository->findByContext(
            PaymentContextType::ORDER,
            (string) $order->getId()
        );

        foreach ($payments as $payment) {
            if ($payment->isPaid()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Retorna o pagamento aprovado mais recente.
     */
    public function getApprovedPayment(AbstractOrder $order): ?Payment
    {
        $payments = $this->paymentRepository->findByContext(
            PaymentContextType::ORDER,
            (string) $order->getId()
        );

        foreach ($payments as $payment) {
            if ($payment->isPaid()) {
                return $payment;
            }
        }

        return null;
    }

    /**
     * Retorna o pagamento mais recente, independente do status.
     */
    public function getLatestPayment(AbstractOrder $order): ?Payment
    {
        return $this->paymentRepository->findLatestByContext(
            PaymentContextType::ORDER,
            (string) $order->getId()
        );
    }

    /**
     * Retorna todos os pagamentos relacionados a um pedido.
     **/
    public function getAllPayments(AbstractOrder $order): array
    {
        return $this->paymentRepository->findByContext(
            PaymentContextType::ORDER,
            (string) $order->getId()
        );
    }

    /**
     * Conta quantos pagamentos existem para um pedido com um status específico.
     */
    public function countPaymentsByStatus(AbstractOrder $order, PaymentStatus $status): int
    {
        return $this->paymentRepository->countByContextAndStatus(
            PaymentContextType::ORDER,
            (string) $order->getId(),
            $status
        );
    }

    /**
     * Lógica centralizada para lidar com falhas de pagamento, seja por expiração ou falha explícita.
     */
    public function handlePaymentFailure(AbstractOrder $order, int $paymentId, string $reason = ''): void
    {
        $maxAttempts = $this->globalConfig->getMaxAttemptsPerOrder();
        $failedCount = ($this->countPaymentsByStatus($order, PaymentStatus::EXPIRED) + 
                        $this->countPaymentsByStatus($order, PaymentStatus::CANCELED));
        
        $currentFailedTotal = $failedCount + 1;

        if ($currentFailedTotal >= $maxAttempts) {
            
            $this->em->wrapInTransaction(function() use ($order) {
                $order->setStatus(OrderStatus::CANCELED);
                $this->em->persist($order);
            });

            $reason = "O pedido foi cancelado automaticamente após atingir o limite máximo de {$maxAttempts} tentativas de pagamento sem sucesso.";
            $this->eventDispatcher->dispatch(
                new OrderCanceledEvent($order, OrderStatus::CANCELED, ActionSource::PAYMENT_GATEWAY, $reason),
                OrderCanceledEvent::NAME
            );
        } else {
            $this->em->wrapInTransaction(function() use ($order) {
                $order->setStatus(OrderStatus::AWAITING_PAYMENT);
                $this->em->persist($order);
            });
            // Para falhas simples, apenas despachamos o evento de tentativa falhou
            $attemptsRemaining = $maxAttempts - $currentFailedTotal;
            
            $this->eventDispatcher->dispatch(new OrderPaymentAttemptFailedEvent(
                $order,
                $paymentId,
                $attemptsRemaining,
                $reason
            ));
        }
    }
}
