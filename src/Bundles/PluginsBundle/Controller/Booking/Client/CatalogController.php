<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Client;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Form\Booking\OrderItemFormType;
use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/catalog', name: 'catalog.')]
class CatalogController extends AbstractController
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

        return $this->render('@Plugin/booking/client/index.html.twig', [
            'catalogItems' => $itemsWithForms,
            'pagination' => $paginatedItems['pagination'],
            'commercialAccount' => $commercialAccount,
            'catalog' => $catalog,
            'draftOrderItemsCount' => $draftOrderItemsCount,
            'searchQuery' => $searchQuery 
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
}
