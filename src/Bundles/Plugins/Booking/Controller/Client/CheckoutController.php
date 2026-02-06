<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Dto\Order\DayOption;
use App\Bundles\Core\Dto\Order\DeliveryOption;
use App\Bundles\Core\Dto\Order\PaymentMethodDto;
use App\Bundles\Core\Dto\Order\PaymentOption;
use App\Bundles\Core\Dto\Order\ScheduleOption;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\PaymentBundle\Service\CheckoutManager;
use App\Bundles\Plugins\Booking\Dto\BookingCheckoutConfigurationDto;
use App\Bundles\Plugins\Booking\Dto\BookingOrderCheckoutDto;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Form\BookingCheckoutType;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Service\CheckoutProcessor;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Doctrine\Common\Collections\Collection;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/checkout', name: 'checkout.')]
class CheckoutController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly ShoppingListItemFormFactory $listItemFormFactory,
        private readonly ShoppingListService $shoppingListService,
        private readonly BookingClientProvider $bookingProvider,
        private readonly CheckoutManager $checkoutManager,
        private readonly SchedulerService $schedulerService,
        private readonly CheckoutProcessor $checkoutProcessor,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(
        WorkspaceProfile $profile,
        Request $request
    ): Response {

        $booking = $this->bookingProvider->getBooking($profile);
        $shoppingList = $this->shoppingListService->getShoppingList($booking);

        // O Manager executa a infraestrutura (Contas) E as regras do Plugin
        $validation = $this->checkoutManager->validateAll(
            $shoppingList, $this->generateUrl("booking_client.shopping_list.index", [
                'workspace_profile_slug' => $profile->getSlug()
            ])
        );

        if (!$validation->isAllowed()) {
            $this->addFlash(Toast::ERROR, $validation->getMessage());
            return $this->redirectToRoute('booking_client.shopping_list.index', [
                'workspace_profile_slug' => $profile->getSlug()
            ]);
        }

        /** @var User $user */
        $user = $this->getUser();

        $enabledDeliveryTypes = $this->getAvailableDeliveryTypes($shoppingList->getItems(), $booking);
        // Obter o primeiro type dos types
        $firstType = null;
        if (count($enabledDeliveryTypes) > 0) {
            $firstType = $enabledDeliveryTypes[0]?->getType();
        }

        $availableSlots = $this->schedulerService->getAvailableSlots($profile, $booking);

        // Setup do Formulário
        $checkoutDto = new BookingOrderCheckoutDto();
        $configDto = new BookingCheckoutConfigurationDto(
            enabledDeliveryTypes: $enabledDeliveryTypes,
            enabledPaymentOnlineMethods: $this->getAvailablePaymentOnlineOptions($profile),
            enabledPaymentLocalMethods: $this->getAvailablePaymentLocalOptions($profile),
            enabledPickupAddresses: $this->getAvailablePickupAddresses($profile),
            enabledUserDeliveryAddresses: $this->getAvailableUserDeliveryAddresses($user),
            enabledScheduleOptions: $this->getAvailableScheduleOptions($profile, $booking, $firstType),
            dayOptions: $availableSlots
        );
        $form = $this->createForm(BookingCheckoutType::class, $checkoutDto, [
            'config' => $configDto
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    /** @var BookingOrderCheckoutDto $data */
                    $data = $form->getData();
                    $this->checkoutProcessor->process($shoppingList, $data, $availableSlots);
                    $this->addFlash(Toast::SUCCESS, 'Seu pedido foi finalizado com sucesso.');
                    return $this->redirectToRoute("user.purchases.index");
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, "Ocorreu um erro inesperado. Tente novamente.");
                }
            } else {
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? 'Algo deu errado verifique os dados e tente novamente.');
            }
        }
        
        // Renderiza a página de checkout
        return $this->render('@BookingPlugin/client/checkout.html.twig', [
            "form" => $form->createView(),
            "workspaceProfile" => $profile,
            "shoppingList" => $shoppingList,
            "firstType" => $firstType
        ]);
    }

    private function getAvailableScheduleOptions(WorkspaceProfile $profile, Booking $booking, ?DeliveryType $firstType): array 
    {
        $options = [];

        // Calcula o tempo real que levaria (ex: Agora + 40min)
        $estimatedToday = $this->schedulerService->calculateScheduledTime($profile, $firstType, $booking, true);
        // Verificamos se o cálculo não pulou para amanhã (caso o calculateScheduledTime retorne amanhã por padrão)
        $isStillToday = $estimatedToday->format('Y-m-d') === (new \DateTimeImmutable())->format('Y-m-d');
        // O negocio ainda estará aberto quando esse tempo chegar?
        $isOpenAtEstimatedTime = $this->schedulerService->isBusinessOpenAt($profile, $estimatedToday);

        if ($isOpenAtEstimatedTime && $isStillToday && $firstType) {
            // Calculamos os dois cenários
            $timeDelivery = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::DELIVERY, $booking, true);
            $timePickup = $this->schedulerService->calculateScheduledTime($profile, DeliveryType::PICKUP, $booking, true);

            // Definimos qual span começa visível baseado no tipo de entrega atual
            $isDelivery = $firstType->isDelivery();

            $description = sprintf(
                '<span class="js-schedule-delivery-desc %s">Receba hoje por volta das <b>%s</b> finalizando agora!</span>' .
                '<span class="js-schedule-pickup-desc %s">Pronto para retirada a partir das <b>%s</b> finalizando agora!</span>',
                $isDelivery ? '' : 'hidden', // Mostra se for delivery, senão esconde
                $timeDelivery->format('H:i'),
                !$isDelivery ? '' : 'hidden', // Mostra se NÃO for delivery (pickup), senão esconde
                $timePickup->format('H:i')
            );

            $options[] = new ScheduleOption(
                type: ScheduleType::IMMEDIATE,
                label: "Hoje",
                description: $description,
                icon: "lucide:zap"
            );
        }

        if ($booking->isSchedulingEnabled() && $firstType) {
            $availableSlots = $this->schedulerService->getAvailableSlots($profile, $booking);

            if (!empty($availableSlots)) {
                // Usamos o método getDayName() de cada DTO
                $dayNames = array_map(
                    fn(DayOption $slot) => $slot->getDayName(), 
                    array_slice($availableSlots, 0, 4)
                );

                $daysDescription = implode(', ', $dayNames) . (count($availableSlots) > 4 ? '...' : '');

                $options[] = new ScheduleOption(
                    type: ScheduleType::SCHEDULED,
                    label: "Agendar",
                    description: $daysDescription,
                    icon: "lucide:calendar-range"
                );
            }
        }
       
        return $options;
    }

    private function getAvailablePickupAddresses(WorkspaceProfile $profile): array
    {
        // Retornamos a coleção de objetos Address. 
        // O ChoiceType usará esses objetos para popular o DTO.
        return $profile->getAddresses()->toArray();
    }

    private function getAvailableUserDeliveryAddresses(User $user): array
    {
        $addr = $user->getAddress();
        // Retornamos o objeto, não a string formatada.
        return $addr ? [$addr] : [];
    }

    /**
     * Retorna apenas os tipos de entrega que TODOS os itens do carrinho suportam.
     * Graças ao BookingRulesValidator, sabemos que este array nunca será vazio.
     * @return array<int, DeliveryOption>|array{}
     */
    private function getAvailableDeliveryTypes(Collection $items, Booking $booking): array
    {
        $supportsDelivery = true;
        $supportsPickup = true;

        foreach ($items as $item) {
            if (!$item->isDelivery()) $supportsDelivery = false;
            if (!$item->isPickup()) $supportsPickup = false;
        }

        $options = [];

        if ($supportsDelivery) {
            $options[] = new DeliveryOption(
                type: DeliveryType::DELIVERY,
                feeCents: $booking->getDeliveryFeeCents(),
                label: DeliveryType::DELIVERY->getLabel(),
                description: 'Receba no seu endereço.',
                icon: 'truck'
            );
        }

        if ($supportsPickup) {
            $options[] = new DeliveryOption(
                type: DeliveryType::PICKUP,
                feeCents: $booking->getPickupFeeCents(),
                label: DeliveryType::PICKUP->getLabel(),
                description: 'Retire em nossa unidade.',
                icon: 'store'
            );
        }

        return $options;
    }

    private function getAvailablePaymentOnlineOptions(WorkspaceProfile $profile): array {
        $options = [];
        if ($profile->getPaymentMethodSetting()?->getEnableOnlinePayment()){
            $gateway = $profile->getPreferredGateway();
            $account = $gateway ? $profile->getConnectedAccountByGateway($gateway) : null;

            // Pagamento ONLINE (Baseado no Gateway Conectado)
            if ($account && $account->isFullyEnabled()) {
                $methods = [];
                if ($account->isAllowPix()) {
                    $methods[] = new PaymentMethodDto('pix', 'PIX', 'qr-code');
                }
                if ($account->isAllowCreditCard()) {
                    $methods[] = new PaymentMethodDto('credit_card', 'Cartão de Crédito', 'credit-card');
                }
                if ($account->isAllowTicket()) {
                    $methods[] = new PaymentMethodDto('ticket', 'Boleto', 'barcode');
                }

                if (!empty($methods)) {
                    $options[] = new PaymentOption(
                        flow: PaymentFlow::ONLINE,
                        label: PaymentFlow::ONLINE->getLabel(),
                        description: sprintf("Via %s", $gateway->getLabel()),
                        icon: $gateway->getIcon(),
                        methods: $methods
                    );
                }
            }
        }
        return $options;
    }

    private function getAvailablePaymentLocalOptions(WorkspaceProfile $profile): array
    {
        $options = [];
        $settings = $profile->getPaymentMethodSetting();

        if ($settings && $settings->getEnableCashOnDelivery()) {
            $methods = [];

            // Verifica cada método físico individualmente
            if ($settings->isAcceptCash()) {
                $methods[] = new PaymentMethodDto('cash', 'Dinheiro', 'banknote');
            }

            if ($settings->isAcceptCardOnDelivery()) {
                $methods[] = new PaymentMethodDto('card_pos', 'Cartão (Maquininha)', 'credit-card');
            }
            
            if ($settings->isAcceptPixOnDelivery()) {
                $methods[] = new PaymentMethodDto('pix_delivery', 'Pix Presencial', 'qr-code');
            }

            // Só adiciona a opção de fluxo "Local" se houver pelo menos um método ativo
            if (!empty($methods)) {
                $options[] = new PaymentOption(
                    flow: PaymentFlow::ON_DELIVERY,
                    label: 'Pagamento na Entrega/Retirada',
                    description: 'Pague diretamente ao entregador ou no balcão.',
                    icon: 'lucide:hand-coins',
                    methods: $methods
                );
            }
        }

        return $options;
    }
}