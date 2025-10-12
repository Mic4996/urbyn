<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Client;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Entity\Booking\Order;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Form\Booking\CheckoutFormType;
use App\Bundles\PluginsBundle\Form\Booking\DTO\CheckoutData;
use App\Bundles\PluginsBundle\Form\Booking\OrderItemFormType;
use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\PluginsBundle\Service\Booking\OrderPricingManager;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Context\AccessContext;
use App\Entity\User;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/order', name: 'order.')]
class OrderController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly BookingOrderService $bookingOrderService,
        private readonly FormFactoryInterface $formFactory,
        private readonly EntityManagerInterface $em
    ) {}

    #[Route(
        '/{item_id}/add-item',
        name: 'add_item',
        defaults: [
            'context' => AccessContext::CLIENT,
            '_item_id' => [
                'fail_route' => 'booking_client.catalog.index',
                'fail_params' => ['commercial_handle_id' => null]
            ]
        ],
        methods: ['POST']
    )]
    public function addToList(CommercialAccount $commercialAccount, BookableItem $bookableItem, Request $request): Response
    {
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        if (!$bookableItem || $bookableItem->getCatalog() !== $catalog) {
            return $this->redirectWithError('Item reservável não encontrado ou não pertence a este catálogo.', $commercialAccount);
        }

        $form = $this->getNamedOrderItemForm($bookableItem->getId(), $bookableItem, $catalog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookingOrderService->addItem($form, $bookableItem, $catalog, $commercialAccount);
                $this->addFlash(Toast::SUCCESS, 'Item adicionado com sucesso à lista.');
                return $this->redirectToRoute('booking_client.catalog.index', [
                    'commercial_handle_id' => $commercialAccount->getHandle()
                ]);
            } catch (UserFacingException $e) {
                return $this->redirectWithError($e->getMessage(), $commercialAccount);
            } catch (\Exception $e) {
                return $this->redirectWithError("Não foi possível adicionar o item a lista.", $commercialAccount);
            }
        } elseif ($form->isSubmitted() && !$form->isValid()) {
            // Obtém a primeira mensagem de erro do formulário
            $errorMessage = $this->getFirstFormError($form, 'Não foi possível adicionar o item a lista.');
            return $this->redirectWithError($errorMessage, $commercialAccount);
        }

        return $this->redirectWithError('Não foi possível adicionar o item a lista.', $commercialAccount);
    }

    /**
     * Visualiza a lista de itens (Order em DRAFT) do usuário para um determinado catálogo.
     */
    #[Route('/list', name: 'booking_draft_order_view', methods: ['GET'])]
    public function viewDraftOrder(
        CommercialAccount $commercialAccount,
    ): Response {
        
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        
        if (!$catalog) {
            throw $this->createNotFoundException('Nenhum catálogo encontrado para esta conta comercial.');
        }
        
        // Obtém a Order em DRAFT ou cria uma nova se não existir
        $order = $this->bookingOrderService->getDraftOrder($catalog);
        $orderPricingManager = new OrderPricingManager($order);

        return $this->render('@Plugin/booking/client/order_draft_view.html.twig', [
            'commercialAccount' => $commercialAccount,
            'order' => $order,
            'orderPricingManager' => $orderPricingManager,
        ]);
    }

    /**
     * Remove um OrderItem específico da lista de reserva atual do usuário.
     * * O OrderItem é injetado via ArgumentResolver (substitui ParamConverter),
     * que garante a segurança e o contexto do item.
     */
    #[Route(
        '/remove-item/{order_item_id}',
        name: 'remove_item',
        defaults: [
            'context' => 'frontend',
            '_order_item_id' => [
                'fail_route' => 'booking_client.order.booking_draft_order_view',
                'fail_params' => ['commercial_handle_id' => null]
            ]
        ],
        methods: ['GET']
    )]
    public function removeItem(
        CommercialAccount $commercialAccount,
        OrderItem $item // Injetado via ArgumentResolver
    ): Response {
        try {
            // A lógica de remoção (e devolução ao estoque) é delegada ao serviço.
            $this->bookingOrderService->removeItemFromOrder($item);
            
            // Adiciona uma mensagem de sucesso
            $this->addFlash(Toast::SUCCESS, sprintf('Item "%s" removido da sua lista de reserva.', $item->getBookableItem()->getName()));
        } catch(UserFacingException $e){
            $this->addFlash(Toast::ERROR, "Não foi possivel remover o item da lista.");
        }
        // Redireciona de volta para a lista de reserva
        return $this->redirectToRoute('booking_client.order.booking_draft_order_view', [
            'commercial_handle_id' => $commercialAccount->getHandle(),
        ]);
    }

    /**
     * Página principal de checkout: exibe resumo e formulário de dados.
     */
/*     #[Route('/checkout', name: 'checkout', methods: ['GET', 'POST'])]
    public function checkout(
        CommercialAccount $commercialAccount,
    ): Response {
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        $order = $this->bookingOrderService->getDraftOrder($catalog);

        // Verificação de segurança (redireciona se estiver vazio)
        if ($order->getItems()->isEmpty()) {
            $this->addFlash(Toast::WARNING, 'Sua lista de reserva está vazia. Adicione itens antes de finalizar.');
            return $this->redirectToRoute('plugin.booking.frontend.booking_draft_order_view', [
                'commercial_handle' => $commercialAccount->getHandle(),
            ]);
        }
        
        // TODO: Criar e manipular o formulário de checkout (Endereço, Pagamento, etc.)
        
        return $this->render('@Plugin/booking/frontend/checkout.html.twig', [
            'commercialAccount' => $commercialAccount,
            'order' => $order,
            // 'checkoutForm' => $checkoutForm->createView(),
        ]);
    } */

    /**
     * Passo 1 do Checkout: Coleta dados de contato, endereço (visualização), logística e pagamento.
     * Requer que o usuário esteja autenticado.
     */
    #[Route('/checkout', name: 'checkout', methods: ['GET', 'POST'])]
    public function checkout(
        CommercialAccount $commercialAccount,
        Request $request,
    ): Response {
        /** @var User $user */
        $user = $this->getUser();
        
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        if (!$catalog) {
            throw $this->createNotFoundException('Nenhum catálogo encontrado para esta conta comercial.');
        }

        /** @var Order $order */
        $order = $this->bookingOrderService->getDraftOrder($catalog);
        
        // 1. Verifica se o Order tem itens, caso contrário, redireciona
        if ($order->getItems()->isEmpty()) {
            $this->addFlash(Toast::WARNING, 'Seu pedido está vazio. Adicione itens antes de prosseguir para o checkout.');
            return $this->redirectToRoute('booking_client.order.booking_draft_order_view', [
                'commercial_handle_id' => $commercialAccount->getHandle()
            ]);
        }

        // 2. Cria o DTO pré-preenchido com dados do usuário
        $checkoutData = CheckoutData::fromUser($user);
        // Instancia o OrderPricingManager para cálculos relacionados a preços e taxas
        $orderPricingManager = new OrderPricingManager($order);
        if($orderPricingManager->hasShippingTypeConflict() || !$orderPricingManager->isMinimumOrderValueMet()) {
            return $this->redirectToRoute('booking_client.order.booking_draft_order_view', [
                'commercial_handle_id' => $commercialAccount->getHandle()
            ]);
        }

        // 3. Cria e manipula o formulário
        $paymentMethodSetting = $commercialAccount->getPaymentMethodSetting();
        $form = $this->createForm(CheckoutFormType::class, $checkoutData, [
            'user' => $user, // Passa o objeto User para o form, se necessário
            'orderPricingManager' => $orderPricingManager, // Passa o OrderPricingManager para o form
            'paymentMethodSetting' => $paymentMethodSetting // Passa as configurações de pagamento para o form
        ]);
        
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // Lógica de Finalização do Checkout
            
            // 4. Mapeia dados do DTO para a Order
            $order->setDeliveryType($checkoutData->deliveryType);
            $order->setPaymentMethod($checkoutData->paymentMethod);
            $order->setNotes($checkoutData->notes);
            
            // O endereço é salvo na Order APENAS se o tipo de entrega for DELIVERY e o User tiver um endereço
            if ($checkoutData->deliveryType === $checkoutData->deliveryType::DELIVERY && $user->getAddress()) {
                // IMPORTANT: Salva a referência do UserAddress atual na Order.
                $order->setDeliveryAddress($user->getAddress());
            } else {
                $order->setDeliveryAddress(null);
            }
            
            // 5. Finaliza o pedido, mudando o status para PENDING_PAYMENT
            $this->bookingOrderService->finalizeOrder($order);

            $this->addFlash(Toast::SUCCESS, 'Seu pedido foi finalizado e está aguardando o pagamento.');
            // Redireciona para a página de confirmação/pagamento (que precisaremos criar)
            return $this->redirectToRoute('plugin.booking.frontend.confirmation_view', [
                'commercial_handle' => $commercialAccount->getHandle(),
                'orderId' => $order->getId()
            ]);
        }

        // 6. Renderiza a página de checkout
        return $this->render('@Plugin/booking/client/checkout.html.twig', [
            'commercialAccount' => $commercialAccount,
            'order' => $order,
            'orderPricingManager' => $orderPricingManager,
            'user' => $user,
            'form' => $form->createView(),
            'userAddress' => $user->getAddress(), // Passa o endereço para exibição
        ]);
    }

    private function getNamedOrderItemForm(string $id, BookableItem $item, Catalog $catalog): FormInterface
    {
        return $this->formFactory->createNamed('order_item_form_' . $id, OrderItemFormType::class, null, [
            'action' => $this->generateUrl('booking_client.order.add_item', [
                'commercial_handle_id' => $catalog->getWorkspace()->getHandle(),
                'item_id' => $id
            ]),
            'bookable_item' => $item,
            'catalog' => $catalog
        ]);
    }

    /**
     * Auxiliar para extrair a primeira mensagem de erro de um formulário.
     */
    private function getFirstFormError(FormInterface $form, string $defaultMessage): string
    {
        /** @var FormError $error */
        foreach ($form->getErrors(true) as $error) {
            // Retorna o erro principal do formulário ou o primeiro erro de campo
            return $error->getMessage();
        }

        return $defaultMessage;
    }

    private function redirectWithError(string $message, CommercialAccount $account): Response
    {
        $this->addFlash(Toast::ERROR, $message);
        return $this->redirectToRoute('booking_client.catalog.index', [
            'commercial_handle_id' => $account->getHandle()
        ]);
    }
}
