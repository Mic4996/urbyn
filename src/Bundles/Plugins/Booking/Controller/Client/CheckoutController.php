<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Plugins\Booking\Form\CheckoutFormType;
use App\Bundles\Plugins\Booking\Form\DTO\CheckoutData;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Bundles\Plugins\Booking\Service\CheckoutService;
use App\Bundles\Plugins\Booking\Service\OrderPricingManager;
use App\Bundles\Plugins\Booking\Service\OrderService;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Entity\User;
use App\Enum\OrderStatus;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/checkout', name: 'checkout.')]
class CheckoutController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly OrderService $orderService,
        private readonly CheckoutService $checkoutService,
        private readonly LoggerInterface $logger
    ) {}

    #[Route(name: 'index', methods: ['GET', 'POST'])]
    public function checkout(
        CommercialAccount $commercialAccount,
        Request $request,
    ): Response {

        /** @var User $user */
        $user = $this->getUser();
        
        $catalog = $this->catalogService->getCatalog($commercialAccount);

        /** @var BookingOrder|null $order */
        $order = $this->orderService->getOrder($catalog, OrderStatus::DRAFT, false);
        if($order === null || $order?->getItems()->isEmpty() || $order?->isGuest()){
            return $this->redirectToRoute('booking_client.list.index', [
                'commercial_handle_id' => $commercialAccount->getHandle()
            ]);
        }

        $validation = $this->checkoutService->validateCheckoutRequirements(
            $commercialAccount, 
            $user,
            $order
        );

        // Instancia o OrderPricingManager para cálculos relacionados a preços e taxas
        $orderPricingManager = new OrderPricingManager($order);

        // Cria e manipula o formulário
        $bookingPluginSettings = $catalog->getSettings();
        $form = $this->createForm(CheckoutFormType::class, new CheckoutData(), [
            'order_pricing_manager' => $orderPricingManager,
            'disabled_submit' => !$validation->isAllowed(),
            'commercial_account' => $commercialAccount,
            'pickup_addresses' => $commercialAccount->getAddresses(),
            'booking_plugin_settings' => $bookingPluginSettings
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $this->checkoutService->processCheckout($form->getData(), $order, $orderPricingManager);
                    return $this->redirectToRoute('booking_client.order.success', [
                        'commercial_handle_id' => $commercialAccount->getHandle(),
                        'orderId' => $order->getId()
                    ]);
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->logger->error('Erro ao processar o checkout: ' . $e->getMessage(), [
                        'exception' => $e,
                        'user_id' => $user->getId(),
                        'order_id' => $order->getId()
                    ]);
                    $this->addFlash(Toast::ERROR, "Não foi possível finalizar o pedido.");
                }
            }else {
                // Lógica para obter a primeira mensagem de erro e exibir como toast
                $firstError = $this->getFirstFormError($form, 'Por favor, corrija os erros no formulário.');
                $this->addFlash(Toast::ERROR, $firstError);
            }
        }

        // Renderiza a página de checkout
        return $this->render('@BookingPlugin/client/checkout.html.twig', [
            'commercialAccount' => $commercialAccount,
            'orderPricingManager' => $orderPricingManager,
            'user' => $user,
            'form' => $form->createView(),
            'userAddress' => $user->getAddress(),
            'validation' => $validation,
            'bookingPluginSettings' => $bookingPluginSettings
        ]);
    }

    private function getFirstFormError(FormInterface $form, string $defaultMessage): string
    {
        foreach ($form->getErrors(true) as $error) {
            // Retorna o erro principal do formulário ou o primeiro erro de campo
            return $error->getMessage();
        }

        return $defaultMessage;
    }
}
