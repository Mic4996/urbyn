<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Client;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\OrderItem;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\PluginsBundle\Service\Booking\CheckoutService;
use App\Bundles\PluginsBundle\Service\Booking\OrderFormFactory;
use App\Bundles\PluginsBundle\Service\Booking\OrderPricingManager;
use App\Bundles\PluginsBundle\Service\Booking\OrderService;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Context\AccessContext;
use App\Enum\OrderStatus;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/list', name: 'list.')]
class ListController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly OrderService $orderService,
        private readonly CheckoutService $checkoutService,
        private readonly OrderFormFactory $orderFormFactory,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Lista os items da reserva do usuário.
     *
     * Este método depende de um Argument Resolvers personalizados:
     *  - {@see App\Http\ArgumentResolver\CommercialAccountClientValueResolver} para injetar o {@see CommercialAccount}.
     *
     * @param CommercialAccount $commercialAccount Conta comercial do usuário autenticado.
     */
    #[Route(name: 'index', methods: ['GET'])]
    public function list(
        CommercialAccount $commercialAccount,
    ): Response {
        
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        
        // Obtém a Order em DRAFT ou cria uma nova se não existir
        $order = $this->orderService->getOrder($catalog, OrderStatus::DRAFT, false);
        $orderPricingManager = new OrderPricingManager($order);
        $validation = $this->checkoutService->validateListItems(
            $order,
        );

        return $this->render('@Plugin/booking/client/list.html.twig', [
            'commercialAccount' => $commercialAccount,
            'order' => $order,
            'orderPricingManager' => $orderPricingManager,
            'validation' => $validation
        ]);
    }

    /**
     * Adiciona um item à lista de reserva do usuário.
     *
     * Este método depende de dois Argument Resolvers personalizados:
     *  - {@see App\Http\ArgumentResolver\CommercialAccountClientValueResolver} para injetar o {@see CommercialAccount}.
     *  - {@see App\Bundles\PluginsBundle\ArgumentResolver\Booking\BookableItemValueResolver} para injetar o {@see BookableItem}.
     *
     * @param CommercialAccount $commercialAccount Conta comercial do usuário autenticado.
     * @param BookableItem $bookableItem Item reservável identificado a partir do contexto da requisição.
     * @param Request $request Objeto da requisição HTTP.
     */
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
    public function addToBookingList(
        CommercialAccount $commercialAccount, 
        BookableItem $bookableItem, 
        Request $request
    ): Response {

        $catalog = $this->catalogService->getCatalog($commercialAccount);
        if (!$bookableItem || $bookableItem->getCatalog() !== $catalog) {
            return $this->redirectWithError('Item reservável não encontrado ou não pertence a este catálogo.', $commercialAccount);
        }

        $form = $this->orderFormFactory->createNamedOrderItemForm($bookableItem->getId(), $bookableItem, $catalog);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                // Adiciona o item à lista de reserva
                $this->orderService->addItem($form, $bookableItem, $catalog, $commercialAccount);
                $this->addFlash(Toast::SUCCESS, 'Item adicionado com sucesso à lista.');
                return $this->redirectToRoute('booking_client.catalog.index', [
                    'commercial_handle_id' => $commercialAccount->getHandle()
                ]);
            } catch (UserFacingException $e) {
                return $this->redirectWithError($e->getMessage(), $commercialAccount);
            } catch (\Exception $e) {
                $this->logger->error('Erro ao adicionar item à lista de reserva.', [
                    'exception' => $e,
                    'commercial_account_id' => $commercialAccount->getId(),
                    'bookable_item_id' => $bookableItem->getId(),
                ]);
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
     * Remove um item da lista de reserva do usuário.
     * 
     * Este método depende de dois Argument Resolvers personalizados:
     *  - {@see App\Http\ArgumentResolver\CommercialAccountClientValueResolver} para injetar o {@see CommercialAccount}.
     *  - {@see App\Bundles\PluginsBundle\ArgumentResolver\Booking\OrderItemValueResolver} para injetar o {@see OrderItem}.
     *
     * @param CommercialAccount $commercialAccount Conta comercial do usuário autenticado.
     * @param OrderItem $item Item do pedido a ser removido.
     */
    #[Route(
        '/remove-item/{order_item_id}',
        name: 'remove_item',
        defaults: [
            'context' => 'frontend',
            '_order_item_id' => [
                'fail_route' => 'booking_client.list.index',
                'fail_params' => ['commercial_handle_id' => null]
            ]
        ],
        methods: ['GET']
    )]
    public function removeItem(
        CommercialAccount $commercialAccount,
        OrderItem $item
    ): Response {
        try {
            // A lógica de remoção (e devolução ao estoque) é delegada ao serviço.
            $this->orderService->removeItemFromOrder($item);
            
            // Adiciona uma mensagem de sucesso
            $this->addFlash(Toast::SUCCESS, sprintf('Item "%s" removido da sua lista de reserva.', $item->getBookableItem()->getName()));
        } catch(UserFacingException $e){
            // Log 
            $this->logger->warning('Erro ao remover item da lista de reserva: ' . $e->getMessage(), [
                'exception' => $e,
                'commercial_account_id' => $commercialAccount->getId(),
                'order_item_id' => $item->getId(),
            ]);
            $this->addFlash(Toast::ERROR, "Não foi possivel remover o item da lista.");
        }
        // Redireciona de volta para a lista de reserva
        return $this->redirectToRoute('booking_client.list.index', [
            'commercial_handle_id' => $commercialAccount->getHandle(),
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