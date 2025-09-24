<?php

namespace App\Bundles\PluginsBundle\Controller\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\PluginsBundle\Form\Booking\BookableItemType;
use App\Bundles\PluginsBundle\Service\Booking\BookableItemService;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\Service\WorkspaceProfileResolverRegistry;
use App\Support\UI\Toast;

#[Route('/panel/plugins/booking/item', name: 'booking_manager.item.')]
#[IsGranted('ROLE_USER')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class BookableItemController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileResolverRegistry $workspaceProfileResolverRegistry,
        private readonly BookableItemService $bookableItemService,
        private readonly CatalogService $catalogService
    ) {
        $this->workspaceProfile = $workspaceProfileResolverRegistry->resolveForCurrentUser();
    }

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(): Response
    {
        $bookableItems = $this->bookableItemService->getItemsByWorkspaceProfile($this->workspaceProfile);
        return $this->render('@Plugin/booking/item/index.html.twig', [
            'bookableItems' => $bookableItems,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(Request $request): Response
    {
        $settings = $this->getCatalogSettings();
        $extencions = [
            'hasColors' => $settings->getHasColors(),
            'hasSizes' => $settings->getHasSizes()
        ];
        $form = $this->createForm(BookableItemType::class, new BookableItem(), [
            'extencions' => $extencions,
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
            return $this->redirectToRoute('plugin.booking_manager.item.index');
        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao criar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@Plugin/booking/item/new.html.twig', [
            'form' => $form,
            'extencions' => $extencions
        ]);
    }

    #[Route(
        '/{item_id}/edit',
        name: 'edit',
        defaults: [
            'context' => 'backend',
            'fail_route' => 'plugin.booking_manager.item.index',
            'fail_params' => []
        ],
        methods: ['GET', 'POST']
    )]
    public function edit(Request $request, BookableItem $item): Response
    {
        $settings = $this->getCatalogSettings();
        $extencions = [
            'hasColors' => $settings->getHasColors(),
            'hasSizes' => $settings->getHasSizes()
        ];
        $form = $this->createForm(BookableItemType::class, $item, [
            'extencions' => $extencions
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookableItemService->updateItem($form, $request, $item);
                $this->addFlash(Toast::SUCCESS, 'Item reservável atualizado com sucesso!');
            } catch (\Throwable) {
                $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item reservável por favor tente novamente.');
            }
            return $this->redirectToRoute('plugin.booking_manager.item.edit',[
                'item_id' => $item->getId()
            ]);

        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@Plugin/booking/item/edit.html.twig', [
            'item' => $item,
            'form' => $form,
            'extencions' => $extencions
        ]);
    }

    #[Route(
        '/{item_id}',
        name: 'delete',
        defaults: [
            'context' => 'backend',
            'fail_route' => 'plugin.booking_manager.item.index',
            'fail_params' => []
        ],
        methods: ['POST']
    )]
    public function delete(Request $request, BookableItem $item): Response
    {
        if ($this->isCsrfTokenValid('delete' . $item->getId(), $request->request->get('_token'))) {
            $this->bookableItemService->deleteItem($item);
            $this->addFlash(Toast::SUCCESS, 'Item reservável removido com sucesso!');
        }

        return $this->redirectToRoute('plugin.booking_manager.item.index');
    }

    private function getCatalogSettings(): BookingPluginSettings
    {
        $catalog = $this->catalogService->getCatalog($this->workspaceProfile);
        return $catalog->getSettings();
    }
}
