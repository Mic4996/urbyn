<?php

namespace App\Bundles\Plugins\Booking\Controller;

use App\Bundles\Core\Traits\Http\HttpResponderTrait;
use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Form\ItemType;
use App\Bundles\Plugins\Booking\Provider\BookingProvider;
use App\Bundles\Plugins\Booking\Repository\CategoryRepository;
use App\Bundles\Plugins\Booking\Service\ShoppingListService;
use App\Context\AccessContext;
use App\Exception\UserFacingException;
use App\Security\Voter\WorkspaceVoter;
use App\Support\UI\Toast;

#[Route(path: '/catalog', name: 'catalog.')]
#[IsGranted(WorkspaceVoter::ACCESS)]
#[IsGranted('PLUGIN_ACCESS_BOOKING')]
class CatalogController extends AbstractController
{
    use HttpResponderTrait;

    public function __construct(
        private readonly BookingProvider $bookingProvider,
        private readonly CatalogService $catalogService,
        private readonly ShoppingListService $shoppingListService,
        private readonly BookingConfig $bookingConfig
    ) {}

    #[Route(name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        // Obter o termo de busca da query string. Use um valor default null.
        $searchQuery = $request->query->get('q', null);
        $categoryId = $request->query->get('category', null);
        $pageNumber = $request->query->getInt('page_number', 1);
        $isHomepage = empty($searchQuery) && null === $categoryId && $pageNumber === 1;

        $catalog = $this->bookingProvider->getCatalog();
        $paginatedItems = $this->catalogService->getPaginatedItems(
            $catalog, 
            $request,
            null,
            null,
            $searchQuery,
            (int)$categoryId
        );

        // Contagem atual vs Limite do YAML
        $currentCount = $catalog->getItems()->count();
        $maxItems = $this->bookingConfig->getCatalogMaxItems();
        $limitReached = $currentCount >= $maxItems;
        $categories = $catalog->getCategories();

        return $this->render('@BookingPlugin/catalog/index.html.twig', [
            'catalogItems' =>  $paginatedItems['items'],
            'pagination' => $paginatedItems['pagination'],
            'limitReached' => $limitReached,
            'maxItems' => $maxItems,
            'currentCount' => $currentCount,
            'categories' => $categories,
            'selectedCategoryId' => $categoryId,
            'searchQuery' => $searchQuery,
            'isHomepage' => $isHomepage
        ]);
    }

    #[Route('/new-item', name: 'new_item', methods: ['GET', 'POST'])]
    public function new(Request $request, CategoryRepository $categoryRepository): Response
    {
        $catalog = $this->bookingProvider->getCatalog();
        $currentCount = $catalog->getItems()->count();
        
        if ($currentCount >= $this->bookingConfig->getCatalogMaxItems()) {
            $this->addFlash(Toast::WARNING, 'Você atingiu o limite de itens do seu catálogo (' . $this->bookingConfig->getCatalogMaxItems() . ').');
            return $this->redirectToRoute('booking_manager.catalog.index');
        }

        $booking = $this->bookingProvider->getBooking();
        $newItem = new Item();
        $categoryId = $request->query->get('category_id');
        if ($categoryId) {
            $category = $categoryRepository->findOneBy([
                'id' => $categoryId,
                'catalog' => $catalog
            ]);
            if ($category) {
                $newItem->setCategory($category);
            }
        }
        $form = $this->createForm(ItemType::class, $newItem, [
            'action' => $this->generateUrl('booking_manager.catalog.new_item'),
            'booking' => $booking,
            'current_image_proportion' => 'square'
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()){
            if ($form->isValid()) {
                try {
                    $this->catalogService->addItem($catalog, $form, $request);
                    $this->addFlash(Toast::SUCCESS, 'Item criado com sucesso!');

                    // Redirecionar
                    return $this->redirectToRoute('booking_manager.catalog.index');
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Erro ao criar o item: ' . $e->getMessage());
                }
            }else{
                $this->addFlash(Toast::ERROR, 'Erro ao criar o item. Verifique os dados informados.');
            }
        }

        return $this->render('@BookingPlugin/catalog/new_item.html.twig', [
            'form' => $form
        ]);
    }

    #[Route(
        '/{item}/edit-item',
        name: 'edit_item',
        defaults: [
            'context' => AccessContext::MANAGER,
            '_item' => [
                'fail_route' => 'booking_manager.catalog.index',
                'fail_params' => []
            ]
        ],
        methods: ['GET', 'POST']
    )]
    public function edit(Request $request, Item $item): Response
    {
        $booking = $this->bookingProvider->getBooking();
        $inShoppingList = $this->shoppingListService->isItemInAnyList($item, $booking);

        $form = $this->createForm(ItemType::class, $item, [
            'booking' => $booking,
            'inShoppingList' => $inShoppingList
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if ($form->isValid()) {
                try {
                    $this->catalogService->updateItem($form, $request, $item);
                    $this->addFlash(Toast::SUCCESS, 'Item atualizado com sucesso!');
                } catch (UserFacingException $e) {
                    $this->addFlash(Toast::ERROR, $e->getMessage());
                } catch (\Exception $e) {
                    $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item: ' . $e->getMessage());
                }
            }else{
                $errorMessage = $this->getFirstFormError($form);
                $this->addFlash(Toast::ERROR, $errorMessage ?? 'Erro ao atualizar o item. Verifique os dados informados.');
            }
        }

        return $this->render('@BookingPlugin/catalog/edit_item.html.twig', [
            'item' => $item,
            'form' => $form
        ]);
    }

    #[Route(
        '/{item}',
        name: 'delete_item',
        defaults: [
            'context' => AccessContext::MANAGER,
            '_item' => [
                'fail_route' => 'booking_manager.catalog.index',
                'fail_params' => []
            ]
        ],
        methods: ['POST']
    )]
    public function delete(Request $request, Item $item): Response
    {
        try {

            $booking = $this->bookingProvider->getBooking();
            if ($item->getCatalog() !== $booking->getCatalog()) {
                $this->addFlash(Toast::ERROR, 'Item não encontrado no seu catálogo.');
                return $this->redirectToRoute('booking_manager.catalog.index');
            }

            if ($this->isCsrfTokenValid('delete' . $item->getId(), $request->request->get('_token'))) {
                $this->catalogService->deleteItem($item);
                $this->addFlash(Toast::SUCCESS, 'Item removido com sucesso!');
            } else {
                $this->addFlash(Toast::ERROR, 'Formulário de remoção inválido.');
            }
        } catch (UserFacingException $e) {
            $this->addFlash(Toast::ERROR, $e->getMessage());
        } catch (\Exception $e) {
            $this->addFlash(Toast::ERROR, 'Erro ao remover o item reservável: ' . $e->getMessage());
        }
        return $this->redirectToRoute('booking_manager.catalog.index');
    }

}
