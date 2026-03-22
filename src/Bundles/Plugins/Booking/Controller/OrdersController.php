<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Dto\Order\OrderLogistcUpdateConfigDto;
use App\Bundles\Core\Dto\Order\OrderPaymentUpdateConfigDto;
use App\Bundles\Core\Dto\Order\OrderScheduleUpdateConfigDto;
use App\Bundles\Core\Entity\Order\OrderAdjustment;
use App\Bundles\Core\Exception\Order\OrderTransitionException;
use App\Bundles\Core\Exception\Order\PaymentRequiredException;
use App\Bundles\Core\Form\Order\OrderAdjustmentDeleteType;
use App\Bundles\Core\Form\Order\OrderAdjustmentType;
use App\Bundles\Core\Form\Order\OrderCancelType;
use App\Bundles\Core\Form\Order\OrderLogisticsUpdateType;
use App\Bundles\Core\Form\Order\OrderPaymentUpdateType;
use App\Bundles\Core\Form\Order\OrderScheduleUpdateType;
use App\Bundles\Core\Form\Order\OrderStatusUpdateType;
use App\Bundles\Core\Service\Workspace\CheckoutPolicy;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\PaymentBundle\Service\PaymentService;
use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Policy\OrderEditPolicy;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Entity\Abstracts\AbstractOrder;
use App\Enum\ActionSource;
use App\Enum\OrderChangeField;
use App\Enum\OrderStatus;
use App\Security\Voter\WorkspaceVoter;
use App\Bundles\OrderBundle\Service\AbstractOrderService;
use App\Bundles\OrderBundle\Service\OrderStatusTransitionManager;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Support\UI\Toast;
use Symfony\Component\Form\FormInterface;

#[Route(path: '/orders', name: 'orders.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
#[IsGranted('PLUGIN_ACCESS_BOOKING')]
class OrdersController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly CatalogService $catalogService,
        private readonly ShoppingListService $shoppingListService,
        private readonly BookingConfig $bookingConfig,
        private readonly AbstractOrderService $orderService,
        private readonly PaymentService $paymentService,
        private readonly PaymentRepository $paymentRepository,
        private readonly SchedulerService $schedulerService,
        private readonly OrderEditPolicy $editPolicy
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $booking = $this->bookingProvider->getCatalog();
        $orders = $this->catalogService->getPaginatedOrders($booking, $request);

        return $this->render('@BookingPlugin/orders_index.html.twig', [
            'orders' => $orders['orders'],
            'pagination' => $orders['pagination']
        ]);
    }

    #[Route(path: '/{order}', name: 'details', methods: ['GET', 'POST'])]
    public function details(
        AbstractOrder $order, 
        Request $request, 
        OrderStatusTransitionManager $transitionManager, 
        CheckoutPolicy $checkoutPolicy
        ): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $workspace = $booking->getWorkspace();
        
        if ($order && $order->getSeller()->getId() !== $workspace->getId()) {
            throw $this->createNotFoundException('O pedido solicitado não foi encontrado ou você não tem permissão para acessá-lo.');
        }

        $transitions = $transitionManager->getAllowedTransitions($order, $order->getStatus());
        $allowedFields = $this->editPolicy->getAllowedFields($order);

        // --- PROCESSAMENTO DE STATUS ---
        $formsManager = $this->getFormsManager($order, $transitions);
        if ($response = $this->handleStatusForm($request, $order, $formsManager, $transitions)) return $response;
        if ($response = $this->handleCancelForm($request, $order, $formsManager)) return $response;

        // --- FORMULÁRIOS DE EDIÇÃO (DINÂMICOS) ---
        $id = $order->getId();

        // Pagamento
        $paymentForm = $this->createPaymentFlowForm($order, $booking, $checkoutPolicy, $allowedFields);
        if ($this->processEditForm($request, $paymentForm, fn($data) => 
            $this->orderService->updatePaymentFlow($data['paymentFlow'], $data['onlineMethod'], $data['localMethod'], $order)
        , 'Fluxo de pagamento atualizado!')) return $this->refresh($id);

        // Logística
        $logisticsForm = $this->createLogisticsForm($order, $booking, $checkoutPolicy, $allowedFields);
        if ($this->processEditForm($request, $logisticsForm, fn($data) => 
            $this->orderService->updateLogistics($order, $data['deliveryType'], $data['pickupLocation'], $data['userDeliveryAddress'], $booking->getDeliveryFeeCents(), $booking->getPickupFeeCents())
        , 'Logística atualizada!')) return $this->refresh($id);

        // Agendamento
        $scheduleForm = $this->createScheduleForm($order, $booking, $checkoutPolicy, $allowedFields);
        if ($this->processEditForm($request, $scheduleForm, function($data) use ($order, $booking) {
            $estimated = $this->schedulerService->calculateScheduledTime($booking->getWorkspace(), $order->getDeliveryType(), $booking, true);
            $availableSlots = $this->schedulerService->getAvailableSlots($booking->getWorkspace(), $booking);
            $this->orderService->updateSchedule($order, $data['schedule'], $data['scheduledDay'], $data['scheduledHour'], $availableSlots, $estimated);
        }, 'Agendamento atualizado!')) return $this->refresh($id);

        // Ajustes
        $adjForm = $this->createAdjustmentForm($allowedFields);
        if ($this->processEditForm($request, $adjForm, fn($data) => 
            $this->orderService->addAdjustment($order, $data)
        , 'Ajuste adicionado!')) return $this->refresh($id);

        $payment = $this->orderService->getLatestPayment($order);
        $payments = $this->orderService->getAllPayments($order);

        $scheduleOptions = $checkoutPolicy->getAvailableScheduleOptions($workspace, $booking);
        $deliveryTypes = $checkoutPolicy->getAvailableDeliveryTypes($booking);

        return $this->render("@BookingPlugin/order_details.html.twig", [
            'order' => $order,
            'currentPayment' => $payment,
            'payments' => $payments,
            'transitions' => $transitions,
            'statusForm' => $formsManager['statusForm']?->createView(),
            'cancelForm' => $formsManager['cancelForm']?->createView(),
            'paymentFlowForm' => $paymentForm->createView(),
            'logisticsForm' => $logisticsForm->createView(),
            'scheduleForm' => $scheduleForm->createView(),
            'adjustmentForm' => $adjForm->createView(),
            'deleteForms' => $this->createDeleteForms($order),
            'allowedFields' => $allowedFields,

            "paymentMethods" => $workspace->getPaymentMethods(),
            "scheduleOptions" => $scheduleOptions,
            "deliveryTypes" => $deliveryTypes,
        ]);
    }

    private function processEditForm(Request $request, FormInterface $form, callable $action, string $msg): bool
    {
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $action($form->getData());
                $this->addFlash(Toast::SUCCESS, $msg);
                return true;
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            }
        }
        return false;
    }

    private function createLogisticsForm(AbstractOrder $order, Booking $booking, CheckoutPolicy $checkoutPolicy, array $allowedFields): FormInterface
    {
        $deliveryTypes = $checkoutPolicy->getGlobalDeliveryOptions($booking);
        $pickupAddresses = $checkoutPolicy->getAvailablePickupAddresses($booking->getWorkspace());
        $userDeliveryAddress = $checkoutPolicy->getAvailableUserDeliveryAddresses($order->getUser());

        return $this->createForm(OrderLogisticsUpdateType::class, [
            'deliveryType' => $order->getDeliveryType(),
            'pickupLocation' => $order->getPickupAddressText(),
            'userDeliveryAddress' => $order->getDeliveryAddressText(),
            ], [
            'delivery_types' => $deliveryTypes,
            'pickup_addresses' => $pickupAddresses,
            'user_addresses' => $userDeliveryAddress,
            'disable_form' => !in_array(OrderChangeField::LOGISTICS, $allowedFields, true)
        ]);
    }

    private function createPaymentFlowForm(AbstractOrder $order, Booking $booking, CheckoutPolicy $checkoutPolicy, array $allowedFields): FormInterface
    {
        return $this->createForm(OrderPaymentUpdateType::class, [
            'paymentMethod' => $order->getPaymentMethod(),
        ], [
            'payment_options' => $checkoutPolicy->getPaymentOptions($booking->getWorkspace()),
            'disable_form' => !in_array(OrderChangeField::PAYMENT_FLOW, $allowedFields, true)
        ]);
    }

    private function createScheduleForm(AbstractOrder $order, Booking $booking, CheckoutPolicy $checkoutPolicy, array $allowedFields): FormInterface
    {
        $workspace = $booking->getWorkspace();
        $scheduleOptions = $checkoutPolicy->getAvailableScheduleOptions($workspace, $booking);
        $availableSlots = $this->schedulerService->getAvailableSlots($workspace, $booking);

        $hourRange = null;
        if ($order->getScheduleType()->isScheduled() && $order->getScheduledAt() && $order->getScheduledEndAt()) {
            $hourRange = sprintf(
                '%s - %s',
                $order->getScheduledAt()->format('H:i'),
                $order->getScheduledEndAt()->format('H:i')
            );
        }
        
        $formData = array_filter([
            'schedule'       => $order->getScheduleType(),
            'scheduledDay'  => $order->getScheduledAt()?->format('Y-m-d'),
            'scheduledHour' => $hourRange,
        ]);

        return $this->createForm(OrderScheduleUpdateType::class, $formData, [
            'schedule_options' => $scheduleOptions,
            'schedule_day_options' => $availableSlots,
            'disable_form' => !in_array(OrderChangeField::SCHEDULE, $allowedFields, true)
        ]);
    }

    private function createAdjustmentForm(array $allowedFields): FormInterface
    {
        return $this->createForm(OrderAdjustmentType::class, null, [
            'disable_form' => !in_array(OrderChangeField::ADJUSTMENTS, $allowedFields, true)
        ]);
    }
    
    private function createDeleteForms(AbstractOrder $order): array
    {
        $forms = [];
        foreach ($order->getAdjustments() as $adj) {
            $forms[$adj->getId()] = $this->createForm(OrderAdjustmentDeleteType::class, $adj, [
                'action' => $adj->getId() === null || $adj->getOrder() === null ? '#' : $this->generateUrl('booking_manager.orders.adjustment_delete', ['order' => $order->getId(), 'adjustment' => $adj->getId()]),
            ])->createView();
        }
        return $forms;
    }

    private function handleStatusForm(Request $request, AbstractOrder $order, array $formsManager, array $transitions): ?Response
    {
        $statusForm = $formsManager['statusForm'];
        if (!$statusForm) {
            return null;
        }

        $statusForm->handleRequest($request);
        if ($statusForm->isSubmitted() && $statusForm->isValid()) {
            $data = $statusForm->getData();
            $targetStatus = OrderStatus::tryFrom($data['next_status'] ?? '');

            if (!$targetStatus || !in_array($targetStatus, $transitions, true)) {
                $this->addFlash(Toast::ERROR, 'Transição de status inválida.');
            } else {
                try {
                    $this->orderService->updateStatus($order, $targetStatus, ActionSource::SELLER);
                    $this->addFlash(Toast::SUCCESS, "Status do pedido alterado para {$targetStatus->label()}");
                } catch (PaymentRequiredException $e) {
                    $this->addFlash(Toast::WARNING, $e->getMessage());
                } catch (OrderTransitionException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Erro inesperado ao alterar o status.');
                }
            }
            return $this->refresh($order->getId());
        }

        return null;
    }

    private function handleCancelForm(Request $request, AbstractOrder $order, array $formsManager): ?Response
    {
        $cancelForm = $formsManager['cancelForm'];
        if (!$cancelForm) {
            return null;
        }

        $cancelForm->handleRequest($request);
        if ($cancelForm->isSubmitted() && $cancelForm->isValid()) {
            try {
                $reason = $cancelForm->get('reason')->getData();
                $details = $cancelForm->get('details')->getData();
                $fullReason = sprintf('%s - %s', $reason, $details);

                $this->orderService->cancel($order, $fullReason, ActionSource::SELLER);
                $this->addFlash(Toast::SUCCESS, 'Pedido cancelado com sucesso!');
            } catch (\LogicException $e) {
                $this->addFlash(Toast::ERROR, $e->getMessage());
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Erro ao tentar cancelar o pedido.');
            }
            return $this->refresh($order->getId());
        }

        return null;
    }

    private function refresh(int $id): Response 
    {
        return $this->redirectToRoute('booking_manager.orders.details', ['order' => $id]);
    }

    #[Route('/{order}/adjustment/{adjustment}/delete', name: 'adjustment_delete', methods: ['POST'])]
    public function deleteAdjustment(
        Request $request, 
        AbstractOrder $order,
        OrderAdjustment $adjustment
    ): Response {

        $booking = $this->bookingProvider->getBooking();
        $workspace = $booking->getWorkspace();

         // Verifica se o ajuste pertence ao pedido
         if ($adjustment->getOrder()->getSeller() !== $workspace || $adjustment->getOrder()->getId() !== $order->getId()) {
            $this->addFlash(Toast::ERROR, 'Ajuste não encontrado para este pedido.');
            return $this->redirectToRoute('booking_manager.orders.details', ['order' => $order->getId()]);
        }

        $allowedFields = $this->editPolicy->getAllowedFields($order);
        if (!in_array(OrderChangeField::ADJUSTMENTS, $allowedFields, true)) {
            $this->addFlash(Toast::ERROR, 'Não é possível remover ajustes neste momento.');
            return $this->redirectToRoute('booking_manager.orders.details', ['order' => $order->getId()]);
        }

        $form = $this->createForm(OrderAdjustmentDeleteType::class, $adjustment);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->orderService->removeAdjustment($order, $form->getData());
                $this->addFlash(Toast::SUCCESS, 'O ajuste foi removido e o total recalculado.');
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Não foi possível remover o ajuste.');
            }
        } else {
            $this->addFlash(Toast::ERROR, 'Token de segurança inválido. Tente novamente.');
        }

        // Redireciona de volta para a visualização do pedido
        return $this->redirectToRoute('booking_manager.orders.details', ['order' => $order->getId()]);
    }

    private function getFormsManager(AbstractOrder $order, array $transitions): array 
    {
        $manager = [
            'statusForm' => null,
            'cancelForm' => null,
        ];

        if (!empty($transitions)) {
            // Pegamos apenas a primeira transição
            $nextStatus = ($transitions[0] !== null && $transitions[0] !== OrderStatus::CANCELED) ? $transitions[0] : null;
            if ($nextStatus) {
                $manager['statusForm'] = $this->createForm(OrderStatusUpdateType::class, [
                    'next_status' => $nextStatus->value
                ], [
                    'action' => $this->generateUrl('booking_manager.orders.details', ['order' => $order->getId()]),
                ]);
            }
        }

        if (in_array(OrderStatus::CANCELED, $transitions, true)) {
            $manager['cancelForm'] = $this->createForm(OrderCancelType::class, null, [
                'is_admin' => true,
                'action' => $this->generateUrl('booking_manager.orders.details', ['order' => $order->getId()]),
            ]);
        }

        return $manager;
    }
}