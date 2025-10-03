<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Frontend;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Form\Booking\OrderItemFormType;
use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Exception\UserFacingException;
use App\Support\UI\Toast;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/{commercial_handle}/booking', name: 'booking.frontend.')]
class BookableItemsController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly BookingOrderService $bookingOrderService,
        private readonly FormFactoryInterface $formFactory,
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount, Request $request): Response
    {
        $catalog = $this->catalogService->getCatalog($commercialAccount);

        // Obter o termo de busca da query string. Use um valor default null.
        $searchQuery = $request->query->get('q');

        // O getDraftOrder agora retorna ?Order (Order ou null), como definimos.
        $order = $this->bookingOrderService->getDraftOrder($catalog); 
        
        // Passa o termo de busca para o Service
        $paginatedItems = $this->catalogService->getPaginatedItems(
            $catalog, 
            $request, 
            $order,
            $searchQuery
        );

        $itemsWithForms = [];

        foreach ($paginatedItems['items'] as $item) {
            $id = $item->getId();
            $itemsWithForms[$id] = [
                'item' => $item,
                'orderForm' => $this->getNamedOrderItemForm($id, $item, $catalog)->createView()
            ];
        }

        // Contagem de itens no pedido rascunho (se houver)
        $draftOrderItemsCount = $this->bookingOrderService->getDraftOrderItemsCount($catalog);

        return $this->render('@Plugin/booking/frontend/index.html.twig', [
            'catalogItems' => $itemsWithForms,
            'pagination' => $paginatedItems['pagination'],
            'commercialAccount' => $commercialAccount,
            'catalog' => $catalog,
            'draftOrderItemsCount' => $draftOrderItemsCount,
            'searchQuery' => $searchQuery 
        ]);
    }

    #[Route(
        '/{item_id}/add-to-list',
        name: 'add_to_list',
        defaults: [
            'context' => 'frontend',
            '_item_id' => [
                'fail_route' => 'plugin.booking.frontend.index',
                'fail_params' => ['commercial_handle' => null]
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
                return $this->redirectToRoute('plugin.booking.frontend.index', [
                    'commercial_handle' => $commercialAccount->getHandle()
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
        return $this->redirectToRoute('plugin.booking.frontend.index', [
            'commercial_handle' => $account->getHandle()
        ]);
    }
    
    private function getNamedOrderItemForm(string $id, BookableItem $item, Catalog $catalog): FormInterface
    {
        return $this->formFactory->createNamed('order_item_form_' . $id, OrderItemFormType::class, null, [
            'action' => $this->generateUrl('plugin.booking.frontend.add_to_list', [
                'commercial_handle' => $catalog->getWorkspace()->getHandle(),
                'item_id' => $id
            ]),
            'bookable_item' => $item,
            'catalog' => $catalog
        ]);
    }
}
