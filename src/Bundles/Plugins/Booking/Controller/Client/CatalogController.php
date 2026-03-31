<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/', name: 'catalog.')]
class CatalogController extends AbstractController
{
    public function __construct(
        private readonly CatalogService $catalogService,
        private readonly ShoppingListItemFormFactory $shoppingListItemFormFactory,
        private readonly ShoppingListService $shoppingListService
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(
        WorkspaceProfile $profile, 
        BookingClientProvider $bookingProvider,
        Request $request
    ): Response {

        $booking = $bookingProvider->getBooking($profile);
        $catalog = $booking->getCatalog();

        // Obter o termo de busca da query string. Use um valor default null.
        $searchQuery = $request->query->get('q');
        $categoryId = $request->query->getInt('category') ?: null;

        // Lista de item do usuario/visitante
        $list = $this->shoppingListService->getShoppingList($booking);

        $paginatedItems = $this->catalogService->getPaginatedItems(
            catalog: $catalog, 
            request: $request,
            isAvailable: true,
            list: $list,
            searchQuery: $searchQuery,
            categoryId: $categoryId
        );

        $itemsWithForms = [];

        foreach ($paginatedItems['items'] as $item) {
            $id = $item->getId();
            $itemsWithForms[$id] = [
                'item' => $item,
                'form' => $this->shoppingListItemFormFactory->createNamedItemAddForm($id, $item, $booking)->createView()
            ];
        }

        // Numero de itens na lista
        $itemsCount = $this->shoppingListService->getItemsCount($booking);

        $categories = $catalog->getCategories();

        return $this->render('@BookingPlugin/client/index.html.twig', [
            'catalogItems' => $itemsWithForms,
            'pagination' => $paginatedItems['pagination'],
            'workspaceProfile' => $profile,
            'catalog' => $catalog,
            'itemsCount' => $itemsCount,
            'searchQuery' => $searchQuery,
            'categories' => $categories,
            'currentCategoryId' => $categoryId
        ]);
    }

}