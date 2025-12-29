<?php

namespace App\Bundles\PluginsBundle\Service\Booking;

use App\Bundles\PaymentBundle\Service\CheckoutValidationResult;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Enum\OrderStatus;
use App\Bundles\PluginsBundle\Form\Booking\DTO\CheckoutData;
use App\Bundles\PluginsBundle\Event\Booking\BookingOrderCreatedEvent;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Helper\NumberHelper;
use Doctrine\ORM\EntityManagerInterface;
use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;
use App\Service\Order\OrderStatusTransitionManager;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class CheckoutService
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly DeliverySchedulerService $deliverySchedulerService,
        private readonly OrderStatusTransitionManager $orderStatusTransitionManager,
        private readonly EventDispatcherInterface $eventDispatcher,
        private readonly EntityManagerInterface $em
    ) {}

    public function validateListItems(
        ?BookingOrder $order,
    ): CheckoutValidationResult {  

        $orderPricingManager = new OrderPricingManager($order);

        // Messagem de lista vazia padrão
        if ($order?->getItems()->isEmpty()) {
            return CheckoutValidationResult::deny(
                'Parece que você ainda não adicionou nenhum item a sua lista.'
            );
        }

        // Conflito de tipos de entrega
        if ($orderPricingManager->hasShippingTypeConflict()) {
            return CheckoutValidationResult::deny(
                'Detectamos um conflito nos métodos de envio: os itens selecionados exigem simultaneamente **Entrega** e **Retirada no Local**. ' .
                'Para continuar, garanta que todos os itens possuam o mesmo tipo de envio. Se necessário, finalize um pedido e inicie outro.'
            );
        }

        // Valor mínimo não atingido
        if (!$orderPricingManager->isMinimumOrderValueMet()) {
            return CheckoutValidationResult::deny(sprintf(
                'O valor mínimo do pedido é de **%s**. ' .
                'Adicione mais itens para atingir o valor necessário antes de finalizar sua reserva.',
                NumberHelper::formatToBRL($orderPricingManager->getMinimumOrderValue())
            ));
        }

        if ($order?->isGuest()) {
            $urlLogin = $this->urlGenerator->generate('app_login', [
                "redirect" => $this->urlGenerator->generate('booking_client.list.index', [
                    'commercial_handle_id' => $order->getCatalog()->getWorkspace()->getHandle()
                ])
            ], UrlGeneratorInterface::ABSOLUTE_URL);
            return CheckoutValidationResult::deny(
                'Para prosseguir com o checkout, por favor, faça login ou crie uma conta. ' . 
                '<a href="' . $urlLogin . '" class="font-medium text-primary-600 hover:underline dark:text-primary-500">Entrar ou criar conta</a>'
            );
        }

        return CheckoutValidationResult::allow();
    }

    public function validateCheckoutRequirements(
        WorkspaceProfile $workspaceProfile,
        User $user,
        BookingOrder $order
    ): CheckoutValidationResult {

        // Métodos de pagamento
        $settings = $workspaceProfile->getPaymentMethodSetting();
        if (!$settings || empty($settings->getEnabledMethods())) {
            return CheckoutValidationResult::deny(
                'Nenhum método de pagamento está configurado para este estabelecimento no momento. ' .
                'Tente novamente mais tarde ou entre em contato com o responsável.'
            );
        }

        // Telefone do usuário
        if (empty($user->getPhone())) {
            return CheckoutValidationResult::deny(
                'Adicione um número de telefone ao seu perfil para prosseguir com o checkout.'
            );
        }

        if ($order->getDeliveryType() === DeliveryType::DELIVERY) {
            // Endereço do usuário
            if (empty($user->getAddress())) {
                return CheckoutValidationResult::deny(
                    'Adicione um endereço ao seu perfil para prosseguir com o checkout.'
                );
            }

            // Área de entrega
            /* $pluginSettings = $order->getCatalog()->getSettings();
            if ($pluginSettings instanceof BookingPluginSettings) {
                $deliveryArea = $pluginSettings->getDeliveryArea();
                if ($deliveryArea && !$deliveryArea->containsPoint($user->getAddress()->getLatitude(), $user->getAddress()->getLongitude())) {
                    return CheckoutValidationResult::deny(
                        'Seu endereço está fora da área de entrega deste estabelecimento. ' .
                        'Atualize seu endereço ou escolha a opção de Retirada no Local para continuar.'
                    );
                }
            } */
        }

        return CheckoutValidationResult::allow();
    }

    public function validate(
        BookingOrder $order,
        User $user,
    ): CheckoutValidationResult {

        $workspaceProfile = $order->getCatalog()->getWorkspace();
        if (!$workspaceProfile instanceof WorkspaceProfile) {
            return CheckoutValidationResult::deny(
                'Não foi possível identificar o perfil do estabelecimento. Tente novamente mais tarde.'
            );
        }

        // Validação da lista de itens
        $listValidation = $this->validateListItems($order);
        if (!$listValidation->isAllowed()) {
            return $listValidation;
        }

        // Validação dos requisitos de checkout
        $checkoutValidation = $this->validateCheckoutRequirements($workspaceProfile, $user, $order);
        if (!$checkoutValidation->isAllowed()) {
            return $checkoutValidation;
        }

        return CheckoutValidationResult::allow();
    }

    public function processCheckout(CheckoutData $data, BookingOrder $order, OrderPricingManager $orderPricingManager): void
    {
        $user = $order->getUser();

        // Validação geral do pedido
        $validation = $this->validate($order, $user);
        if (!$validation->isAllowed()) {
            throw new UserFacingException($validation->getMessage());
        }

        // Validação e atribuição de DeliveryType
        $deliveryType = $data->deliveryType ?? null;
        if (!$deliveryType instanceof DeliveryType) {
            throw new UserFacingException('Tipo de entrega inválido.');
        }

        if (!$orderPricingManager->isDeliveryTypeGloballyAvailable($deliveryType)) {
            throw new UserFacingException(sprintf(
                'O tipo de entrega "%s" não está disponível no momento.',
                $deliveryType->getLabel()
            ));
        }

        // Validação e atribuição de PaymentMethod
        $paymentMethod = $data->paymentMethod ?? null;
        if (!$paymentMethod instanceof PaymentMethod) {
            throw new UserFacingException('Método de pagamento inválido.');
        }

        $workspaceProfile = $order->getCatalog()->getWorkspace();
        $paymentMethodSetting = $workspaceProfile->getPaymentMethodSetting();
        if (!in_array($paymentMethod, $paymentMethodSetting?->getEnabledMethods() ?? [])) {
            throw new UserFacingException(sprintf(
                'O método de pagamento "%s" não está disponível no momento.',
                $paymentMethod->getLabel()
            ));
        }

        // Gateway de pagamento
        $paymentGateway = $paymentMethodSetting?->getDefaultOnlinePaymentGateway();
        if ($paymentMethod->isOnline() && !$paymentGateway) {
            throw new UserFacingException(
                'Nenhum gateway de pagamento online está configurado para este estabelecimento no momento. ' .
                'Tente novamente mais tarde ou entre em contato com o responsável.'
            );
        }

        // taxa para o tipo de entrega
        $deliveryFee = $orderPricingManager->getRawCostAmountByDeliveryType($deliveryType);

        // Data de entrega prevista
        $scheduledTime = $this->deliverySchedulerService->calculateScheduledTime(
            $workspaceProfile,
            $deliveryType,
            $order->getCatalog()->getSettings()
        );

        // Montagem do pedido final
        $order
            ->setDeliveryType($deliveryType)
            ->setDeliveryTypeFee((string)$deliveryFee)
            ->setPaymentMethod($paymentMethod)
            ->setGateway($paymentGateway)
            ->setNotes($data->notes)
            ->setDeliveryAddressText(
                $deliveryType === DeliveryType::DELIVERY
                    ? $user->getAddress()?->getFormattedAddress()
                    : null
            )
            ->setPickupAddressText($data->pickupAddressText)
            ->setScheduledAt($scheduledTime)
            ->setCustomerName($user->getFullName())
            ->setCustomerPhone($user->getPhone())
            ->setCustomerEmail($user->getEmail())
            ->setSubtotal((string)$orderPricingManager->getRawTotalBeforeCost())
            ->setTotal((string)$orderPricingManager->getRawTotalAfterCostByDeliveryType($deliveryType))
            ->setItemsCount($orderPricingManager->getItemsCount());

        // Finalização
        $this->finalizeOrder($order);
    }


    /**
     * Finaliza o processo de checkout.
     *
     * @param BookingOrder $order O objeto Order a ser finalizado.
     * @return void
     */
    public function finalizeOrder(BookingOrder $order): void
    {
        $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($order) {
            if ($order->getStatus() !== OrderStatus::DRAFT) {
                throw new \LogicException('O pedido não está em estado de rascunho e não pode ser finalizado.');
            }

            // Novo status
            $newStatus = OrderStatus::AWAITING_CONFIRMATION;

            // Registra transição e histórico (sem flush interno)
            $this->orderStatusTransitionManager->transition(
                $order,
                $newStatus,
                $order->getCustomerName(),
                'Pedido finalizado e aguardando confirmação do estabelecimento.'
            );

            // Define o novo status no pedido
            $order->setStatus($newStatus);
            $em->persist($order);

            // flush global no final
            $em->flush();
        });

        // Dispara evento de pedido criado
        $this->eventDispatcher->dispatch(
            new BookingOrderCreatedEvent($order), 
            BookingOrderCreatedEvent::NAME
        );
    }

}