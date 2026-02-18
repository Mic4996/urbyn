<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Service\Workspace\CheckoutPolicy;
use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\PaymentBundle\Checkout\Registry\CheckoutValidatorRegistry;
use App\Bundles\Plugins\Booking\Dto\BookingCheckoutConfigurationDto;
use App\Bundles\Plugins\Booking\Dto\BookingOrderCheckoutDto;
use App\Bundles\Plugins\Booking\Form\BookingCheckoutType;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Service\CheckoutProcessor;
use App\Bundles\Plugins\Booking\Service\SchedulerService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Entity\User;
use App\Exception\UserFacingException;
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
        $validation = $this->checkoutValidator->validateAll(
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

        $enabledDeliveryTypes = $this->checkoutPolicy->getAvailableDeliveryTypes($shoppingList->getItems(), $booking);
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
            enabledPaymentOnlineMethods: $this->checkoutPolicy->getAvailablePaymentOnlineOptions($profile),
            enabledPaymentLocalMethods: $this->checkoutPolicy->getAvailablePaymentLocalOptions($profile),
            enabledPickupAddresses: $this->checkoutPolicy->getAvailablePickupAddresses($profile),
            enabledUserDeliveryAddresses: $this->checkoutPolicy->getAvailableUserDeliveryAddresses($user),
            enabledScheduleOptions: $this->checkoutPolicy->getAvailableScheduleOptions($profile, $booking, $firstType),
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
}