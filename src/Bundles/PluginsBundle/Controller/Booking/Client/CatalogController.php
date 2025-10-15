<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Client;

use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\PluginsBundle\Service\Booking\OrderFormFactory;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/catalog', name: 'catalog.')]
class CatalogController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly BookingOrderService $bookingOrderService,
        private readonly OrderFormFactory $orderFormFactory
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
                'orderForm' => $this->orderFormFactory->createNamedOrderItemForm($id, $item, $catalog)->createView()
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

}
