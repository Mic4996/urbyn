<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Frontend;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Entity\Booking\Catalog;
use App\Bundles\PluginsBundle\Form\Booking\BookingType;
use App\Bundles\PluginsBundle\Form\Booking\OrderItemFormType;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Service\Booking\CatalogService;
use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Service\BusinessContext;
use App\Bundles\Workspace\AppBusinessBundle\Trait\CommercialAccountAwareTrait;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/{commercial_handle}/booking', name: 'booking_manager.frontend.')]
class BookingFrontendController extends AbstractController
{
    public function __construct(
        private readonly BookableItemRepository $bookableItemRepository,
        private readonly BusinessContext $businessContext,
        private readonly CatalogService $catalogService,
        private readonly FormFactoryInterface $formFactory,
    ) {}

    #[Route('/', name: 'index', methods: ['GET'])]
    public function index(CommercialAccount $commercialAccount, Request $request): Response
    {
        $catalog = $this->catalogService->getCatalog($commercialAccount);
        $paginatedItems = $this->catalogService->getPaginatedItems(
            $catalog, $request
        );

        $itemsWithForms = [];

        foreach ($paginatedItems['items'] as $item) {
            $id = $item->getId();
            $itemsWithForms[$id] = [
                'item' => $item,
                'orderForm' => $this->getNamedOrderItemForm($id, $item, $catalog)->createView()
            ];
        }

        return $this->render('@Plugin/booking/frontend/index.html.twig', [
            'catalogItems' => $itemsWithForms,
            'pagination' => $paginatedItems['pagination'],
            'commercialAccount' => $commercialAccount,
            'catalog' => $catalog,
        ]);
    }

    private function getNamedOrderItemForm(string $id, BookableItem $item, Catalog $catalog): FormInterface
    {
        return $this->formFactory->createNamed('order_item_form_' . $id, OrderItemFormType::class, null, [
            'action' => '#'/* $this->generateUrl('app_business.address_edit', ['addressId' => $addressId]) */,
            'bookable_item' => $item,
            'catalog' => $catalog
        ]);
    }

    #[Route('/{id}/new', name: 'new', methods: ['GET', 'POST'])]
    public function new(CommercialAccount $commercialAccount, BookableItem $bookableItem): Response
    {
        // O método do trait é usado aqui também.
        //$commercialAccount = $this->getCommercialAccount($commercial_handle, $this->businessContext);
        
        // Você pode adicionar mais lógica aqui se necessário
        if ($bookableItem->getWorkspace() !== $commercialAccount) {
            throw new NotFoundHttpException('Item reservável não pertence a esta conta comercial.');
        }

        return $this->render('@Plugin/booking/frontend/new.html.twig', [
            'bookableItem' => $bookableItem,
            'form' => $this->createForm(BookingType::class)->createView(),
        ]);
    }
}
