<?php

namespace App\Bundles\Plugins\Booking\Controller\Manager;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Entity\BookableItem;
use App\Bundles\Plugins\Booking\Entity\BookingPluginSettings;
use App\Bundles\Plugins\Booking\Form\BookableItemType;
use App\Bundles\Plugins\Booking\Service\BookableItemService;
use App\Bundles\Plugins\Booking\Service\CatalogService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Context\AccessContext;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;

#[Route(path: '/catalog', name: 'catalog.')]
#[IsGranted('WORKSPACE_ACCESS')]
class CatalogController extends AbstractController
{
    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly BookableItemService $bookableItemService,
        private readonly CatalogService $catalogService,
        private readonly BookingConfig $bookingConfig
    ) {}

    private function getWorkspaceProfile(): ?WorkspaceProfileInterface {
        return $this->workspaceProfileProvider->getProfile();
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $catalogItems = $this->bookableItemService->getCatalogItems($this->getWorkspaceProfile());

        // Contagem atual vs Limite do YAML
        $currentCount = count($catalogItems);
        $maxItems = $this->bookingConfig->getCatalogMaxItems();
        $limitReached = $currentCount >= $maxItems;

        return $this->render('@BookingPlugin/catalog/index.html.twig', [
            'catalogItems' => $catalogItems,
            'limitReached' => $limitReached,
            'maxItems' => $maxItems,
            'currentCount' => $currentCount,
        ]);
    }

    #[Route('/new-item', name: 'new_item', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $profile = $this->getWorkspaceProfile();
        $currentCount = count($this->bookableItemService->getCatalogItems($profile));
        
        if ($currentCount >= $this->bookingConfig->getCatalogMaxItems()) {
            $this->addFlash(Toast::WARNING, 'Você atingiu o limite de itens do seu catálogo (' . $this->bookingConfig->getCatalogMaxItems() . ').');
            return $this->redirectToRoute('booking_manager.catalog.index');
        }

        $settings = $this->getCatalogSettings();
        $form = $this->createForm(BookableItemType::class, new BookableItem(), [
            'settings' => $settings,
            'current_image_proportion' => 'square'
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookableItemService->createItem($form, $request, $this->getWorkspaceProfile());
                $this->addFlash(Toast::SUCCESS, 'Item reservável criado com sucesso!');
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Erro ao criar o item reservável: ' . $e->getMessage());
            }
            return $this->redirectToRoute('booking_manager.catalog.index');
        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao criar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@BookingPlugin/catalog/new_item.html.twig', [
            'form' => $form,
            'settings' => $settings
        ]);
    }

    #[Route(
        '/{item_id}/edit-item',
        name: 'edit_item',
        defaults: [
            'context' => AccessContext::MANAGER,
            '_item_id' => [
                'fail_route' => 'booking_manager.catalog.index',
                'fail_params' => []
            ]
        ],
        methods: ['GET', 'POST']
    )]
    public function edit(Request $request, BookableItem $item): Response
    {
        $settings = $this->getCatalogSettings();
        $form = $this->createForm(BookableItemType::class, $item, [
            'settings' => $settings
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookableItemService->updateItem($form, $request, $item);
                $this->addFlash(Toast::SUCCESS, 'Item reservável atualizado com sucesso!');
            } catch (\Throwable) {
                $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item reservável por favor tente novamente.');
            }
            return $this->redirectToRoute('booking_manager.catalog.edit_item',[
                'item_id' => $item->getId()
            ]);

        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@BookingPlugin/catalog/edit_item.html.twig', [
            'item' => $item,
            'form' => $form,
            'settings' => $settings
        ]);
    }

    #[Route(
        '/{item_id}',
        name: 'delete_item',
        defaults: [
            'context' => AccessContext::MANAGER,
            '_item_id' => [
                'fail_route' => 'booking_manager.catalog.index',
                'fail_params' => []
            ]
        ],
        methods: ['POST']
    )]
    public function delete(Request $request, BookableItem $item): Response
    {
        if ($this->isCsrfTokenValid('delete' . $item->getId(), $request->request->get('_token'))) {
            $this->bookableItemService->deleteItem($item);
            $this->addFlash(Toast::SUCCESS, 'Item reservável removido com sucesso!');
        }

        return $this->redirectToRoute('booking_manager.catalog.index');
    }

    private function getCatalogSettings(): BookingPluginSettings
    {
        $catalog = $this->catalogService->getCatalog($this->getWorkspaceProfile());
        return $catalog->getSettings();
    }
}
