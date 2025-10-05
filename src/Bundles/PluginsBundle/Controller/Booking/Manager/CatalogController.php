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
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Context\AccessContext;
use App\Support\UI\Toast;

#[Route(
    path: '/catalog',
    name: 'catalog.',
    defaults: [
        'context' => AccessContext::CLIENT,
        '_workspace_profile_id' => [
            'fail_route' => 'app_user.subscription',
            'fail_params' => []
        ]
    ],
    methods: ['GET', 'POST']
)]
//#[Route('/panel/plugins/booking/item', name: 'booking_manager.item.')]
//#[IsGranted('ROLE_USER')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class CatalogController extends AbstractController
{
    public function __construct(
        private readonly BookableItemService $bookableItemService,
        private readonly CatalogService $catalogService
    ) {
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount): Response
    {
        $bookableItems = $this->bookableItemService->getItemsByWorkspaceProfile($commercialAccount);
        return $this->render('@Plugin/booking/item/index.html.twig', [
            'bookableItems' => $bookableItems,
        ]);
    }

    #[Route('/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(CommercialAccount $commercialAccount, Request $request): Response
    {
        $settings = $this->getCatalogSettings($commercialAccount);
        $form = $this->createForm(BookableItemType::class, new BookableItem(), [
            'settings' => $settings,
            'current_image_proportion' => 'square'
        ]);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->bookableItemService->createItem($form, $request, $commercialAccount);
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
            'settings' => $settings
        ]);
    }

    #[Route(
        '/{item_id}/edit',
        name: 'edit',
        defaults: [
            'context' => 'backend',
            '_item_id' => [
                'fail_route' => 'plugin.booking_manager.item.index',
                'fail_params' => []
            ]
        ],
        methods: ['GET', 'POST']
    )]
    public function edit(CommercialAccount $commercialAccount, Request $request, BookableItem $item): Response
    {
        $settings = $this->getCatalogSettings($commercialAccount);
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
            return $this->redirectToRoute('plugin.booking_manager.item.edit',[
                'item_id' => $item->getId()
            ]);

        }elseif ($form->isSubmitted() && !$form->isValid()) {
            $this->addFlash(Toast::ERROR, 'Erro ao atualizar o item reservável. Verifique os dados informados.');
        }

        return $this->render('@Plugin/booking/item/edit.html.twig', [
            'item' => $item,
            'form' => $form,
            'settings' => $settings
        ]);
    }

    #[Route(
        '/{item_id}',
        name: 'delete',
        defaults: [
            'context' => 'backend',
            '_item_id' => [
                'fail_route' => 'plugin.booking_manager.item.index',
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

        return $this->redirectToRoute('plugin.booking_manager.item.index');
    }

    private function getCatalogSettings(CommercialAccount $commercialAccount): BookingPluginSettings
    {
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        return $catalog->getSettings();
    }
}
