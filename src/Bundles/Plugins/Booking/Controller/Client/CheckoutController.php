<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Dto\Order\OrderCheckoutDataConfigDto;
use App\Bundles\Core\Dto\Order\OrderCheckoutDto;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Bundles\Core\Form\Order\CheckoutType;
use App\Bundles\Core\Service\Workspace\CheckoutPolicy;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\PaymentBundle\Checkout\Registry\CheckoutValidatorRegistry;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Service\CheckoutProcessor;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Repository\AbstractOrderRepository;
use App\Support\UI\Toast;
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
        private readonly CheckoutValidatorRegistry $checkoutValidator,
        private readonly SchedulerService $schedulerService,
        private readonly CheckoutProcessor $checkoutProcessor,
        private readonly CheckoutPolicy $checkoutPolicy,
        private readonly AbstractOrderRepository $orderRepository,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function index(
        WorkspaceProfile $profile,
        Request $request
    ): Response {

        $booking = $this->bookingProvider->getBooking($profile);
        $shoppingList = $this->shoppingListService->getShoppingList($booking);

        if (!$shoppingList) {
            return $this->redirectToRoute('booking_client.shopping_list.index', [
                'workspace_profile_slug' => $profile->getSlug()
            ]);
        }

        // O Manager executa a infraestrutura (Contas) E as regras do Plugin
        $validation = $this->checkoutValidator->validateAll(
            $shoppingList, $this->generateUrl("booking_client.checkout.index", [
                'workspace_profile_slug' => $profile->getSlug()
            ])
        );

        if (!$validation->isAllowed() && $shoppingList?->getItems()?->isEmpty()) {
            return $this->redirectToRoute('booking_client.shopping_list.index', [
                'workspace_profile_slug' => $profile->getSlug()
            ]);
        }

        /** @var User $user */
        $user = $this->getUser();
        $userIden = $user->getIdentification();

        $deliveryTypes = $this->checkoutPolicy->getAvailableDeliveryTypes($booking);
        $scheduleOptions =$this->checkoutPolicy->getAvailableScheduleOptions($profile, $booking);
        $availableSlots = $this->schedulerService->getAvailableSlots($profile, $booking);
        $paymentOptions = $this->checkoutPolicy->getPaymentOptions($profile, $shoppingList->getItemsTotalCents());
        
        foreach ($scheduleOptions as $option) {
            if ($option->getType()->isImmediate()) {
                $date = new \DateTimeImmutable();
                $options = $this->checkoutPolicy->getPaymentOptions(
                    $profile, $shoppingList->getItemsTotalCents(), $date
                );
                
                $online = [];
                $local = [];

                foreach ($options as $pOpt) {
                    if ($pOpt->getFlow() === PaymentFlow::ONLINE) {
                        $online[] = $pOpt->getMethod()->value;
                    } else {
                        $local[] = $pOpt->getMethod()->value;
                    }
                }
                $option->setOnlinePayments($online);
                $option->setLocalPayments($local);
                break;
            }
        }

        foreach ($availableSlots as $slot) {
            $date = new \DateTimeImmutable($slot->getDate());
            
            $slotPaymentOptions = $this->checkoutPolicy->getPaymentOptions(
                $profile, $shoppingList->getItemsTotalCents(), $date
            );

            $online = [];
            $local = [];

            foreach ($slotPaymentOptions as $option) {
                $methodValue = $option->getMethod()->value;
                
                // Separando pelo fluxo (ONLINE vs ON_DELIVERY)
                if ($option->getFlow() === PaymentFlow::ONLINE) {
                    $online[] = $methodValue;
                } else {
                    $local[] = $methodValue;
                }
            }

            $slot->setOnlinePayments($online);
            $slot->setLocalPayments($local);
        }

        // Setup do Formulário
        $checkoutDto = new OrderCheckoutDto();
        $configDto = new OrderCheckoutDataConfigDto(
            deliveryTypes: $deliveryTypes,
            paymentOptions: $paymentOptions,
            pickupAddresses: $this->checkoutPolicy->getAvailablePickupAddresses($profile),
            userAddresses: $this->checkoutPolicy->getAvailableUserDeliveryAddresses($user),
            scheduleOptions: $scheduleOptions,
            scheduleDays: $availableSlots,
            canTransactOnline: $userIden && $userIden->canTransact()
        );
        $form = $this->createForm(CheckoutType::class, $checkoutDto, [
            'config' => $configDto
        ]);

        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    /** @var OrderCheckoutDto $data */
                    $data = $form->getData();
                    $order = $this->checkoutProcessor->process($shoppingList, $data, $availableSlots);
                    return $this->redirectToRoute("booking_client.checkout.success", [
                        'workspace_profile_slug' => $profile->getSlug(),
                        'order' => $order->getId()
                    ]);
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->logger->error("Erro no Checkout: " . $e->getMessage(), ['exception' => $e]);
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
            "paymentMethods" => $profile->getPaymentMethods(),
            "scheduleOptions" => $scheduleOptions,
            "deliveryTypes" => $deliveryTypes,
            "userIden" => $userIden,
            "validation" => $validation
        ]);
    }

    #[Route('/success/{order}', name: 'success', methods: ['GET'])]
    public function success(
        AbstractOrder $order, 
        WorkspaceProfile $profile
    ): Response {

        if (!$order || $order->getUser() !== $this->getUser()) {
            throw $this->createNotFoundException();
        }

        // Se o pedido já avançou (não está mais aguardando confirmação),
        // redirecionamos para a tela de acompanhamento/detalhes.
        if (!$order->getStatus()->isAwaitingConfirmation()) {
            return $this->redirectToRoute($order->getClientDetailRoute(), [
                'id' => $order->getId()
            ]);
        }

        return $this->render('@BookingPlugin/client/checkout_success.html.twig', [
            'order' => $order,
            'workspaceProfile' => $profile
        ]);
    }
}