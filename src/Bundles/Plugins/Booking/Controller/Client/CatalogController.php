<?php

namespace App\Bundles\Plugins\Booking\Controller\Client;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Provider\BookingClientProvider;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use App\Bundles\Plugins\Booking\Service\ShoppingListItemFormFactory;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Support\UI\Toast;
use Symfony\Bridge\Doctrine\Attribute\MapEntity;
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
        $user = $this->getUser();

        // Obter o termo de busca da query string. Use um valor default null.
        $searchQuery = $request->query->get('q', null);
        $categoryId = $request->query->get('category', null);
        $pageNumber = $request->query->getInt('page_number', 1);
        $isHomepage = empty($searchQuery) && null === $categoryId && $pageNumber === 1;

        // Lista de item do usuario/visitante
        $list = $this->shoppingListService->getShoppingList($booking);

        $paginatedItems = $this->catalogService->getPaginatedItems(
            catalog: $catalog, 
            request: $request,
            isAvailable: true,
            list: $list,
            searchQuery: $searchQuery,
            categoryId: (int)$categoryId,
            excludeFeatured: $isHomepage,
            currentUser: $user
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

        // Categorias em destaque com seus itens e formulários
        $featuredGroups = [];

        if ($isHomepage) {
            // Busca categorias e seus itens já com status de favorito
            $featuredCategories = $this->catalogService->getFeaturedCategoriesWithItems($catalog, $user);

            foreach ($featuredCategories as $category) {
                $itemsData = [];
                
                // Aqui usamos os itens que já possuem ->isFavorited preenchido pela query
                foreach ($category->getItemsForDisplay() as $item) {
                    $itemsData[] = [
                        'entity' => $item, // $item->isFavorited já é true ou false
                        'form'   => $this->shoppingListItemFormFactory
                                        ->createNamedItemAddForm($item->getId(), $item, $booking)
                                        ->createView()
                    ];
                }

                if (!empty($itemsData)) {
                    $featuredGroups[] = [
                        'category' => $category,
                        'items'    => $itemsData
                    ];
                }
            }
        }

        return $this->render('@BookingPlugin/client/index.html.twig', [
            'catalogItems' => $itemsWithForms,
            'pagination' => $paginatedItems['pagination'],
            'workspaceProfile' => $profile,
            'catalog' => $catalog,
            'featuredGroups' => $featuredGroups,
            'itemsCount' => $itemsCount,
            'searchQuery' => $searchQuery,
            'categories' => $categories,
            'currentCategoryId' => $categoryId,
            'isHomepage' => $isHomepage,
        ]);
    }

    #[Route('/item/{slug}', name: 'show', methods: ['GET'])]
    public function show(
        string $slug, // Recebemos apenas a string do slug
        WorkspaceProfile $profile,
        BookingClientProvider $bookingProvider,
        Request $request,
        ItemRepository $itemRepository,
    ): Response {
        
        $booking = $bookingProvider->getBooking($profile);
        $catalog = $booking->getCatalog();
        $user = $this->getUser(); // Pegamos o usuário logado

        // Busca o item com os dados de favoritos injetados
        $item = $itemRepository->findOneWithFavorites($slug, $catalog, $user);

        if (!$item) {
            throw $this->createNotFoundException('Item não encontrado neste catálogo.');
        }

        $from = $request->query->get('from');
        $workspaceSlug = $profile->getSlug();
        $indexUrl = $this->generateUrl('booking_client.catalog.index', ['workspace_profile_slug' => $workspaceSlug]);

        $backUrl = match ($from) {
            'shopping_list' => $this->generateUrl('booking_client.shopping_list.index', ['workspace_profile_slug' => $workspaceSlug]),
            // Busca o caminho exato passado na query string
            'url' => (function() use ($request, $indexUrl) {
                $targetPath = $request->query->get('path');
                
                // Validação Crítica: Só aceita caminhos que começam com "/" 
                // e não contêm "//" (proteção contra open redirect para outros domínios)
                if ($targetPath && str_starts_with($targetPath, '/') && !str_contains($targetPath, '//')) {
                    return $targetPath;
                }
                return $indexUrl;
            })(),

            default => $indexUrl,
        };

        // Disponibilidade: Se o item estiver inativo, redireciona com aviso
        if (!$item->isAvailable()) {
            $this->addFlash(Toast::WARNING, 'Este item não está disponível no momento.');
            return $this->redirect($backUrl);
        }

        $itemsCount = $this->shoppingListService->getItemsCount($booking);
        
        // Criamos o formulário de adição (mesma lógica do modal para consistência)
        $form = $this->shoppingListItemFormFactory->createNamedItemAddForm(
            $item->getId(), 
            $item, 
            $booking
        )->createView();

        return $this->render('@BookingPlugin/client/item_show.html.twig', [
            'item' => $item,
            'form' => $form,
            'workspaceProfile' => $profile,
            'catalog' => $catalog,
            'itemsCount' => $itemsCount,
            'backUrl' => $backUrl
        ]);
    }
}