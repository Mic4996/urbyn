<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Manager;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\PluginsBundle\Form\Booking\BookableItemType;
use App\Bundles\PluginsBundle\Service\Booking\BookableItemService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Context\AccessContext;
use App\Provider\WorkspaceProfileProvider;
use App\Support\UI\Toast;

#[Route(path: '/catalog', name: 'catalog.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class CatalogController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly BookableItemService $bookableItemService,
        private readonly CatalogService $catalogService
    ) {
        $this->workspaceProfile = $workspaceProfileProvider->getProfile();
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $catalogItems = $this->bookableItemService->getCatalogItems($this->workspaceProfile);
        return $this->render('@Plugin/booking/catalog/index.html.twig', [
            'catalogItems' => $catalogItems,
        ]);
    }

    #[Route('/new-item', name: 'new_item', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $settings = $this->getCatalogSettings();
        $form = $this->createForm(BookableItemType::class, new BookableItem(), [
            'settings' => $settings,
            'current_image_proportion' => 'square'
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookableItemService->createItem($form, $request, $this->workspaceProfile);
                $this->addFlash(Toast::SUCCESS, 'Item reservável criado com sucesso!');
            } catch (\Exception $e) {
                $this->addFlash(Toast::ERROR, 'Erro ao criar o item reservável: ' . $e->getMessage());
            }
            return $this->redirectToRoute('booking_manager.catalog.index');
        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao criar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@Plugin/booking/catalog/new_item.html.twig', [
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

        return $this->render('@Plugin/booking/catalog/edit_item.html.twig', [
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
        $catalog = $this->catalogService->getCatalog($this->workspaceProfile);
        return $catalog->getSettings();
    }
}
