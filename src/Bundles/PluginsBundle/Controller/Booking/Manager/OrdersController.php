<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Manager;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Bundles\PluginsBundle\Service\Booking\BookableItemService;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\DTO\OrderManagementData;
use App\Form\OrderManagementType;
use App\Provider\WorkspaceProfileProvider;
use App\Service\AbstractOrderService;

#[Route(path: '/orders', name: 'orders.')]
#[IsGranted('COMMERCIAL_ACCOUNT_ACCESS')]
class OrdersController extends AbstractController
{
    private ?WorkspaceProfileInterface $workspaceProfile = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly BookableItemService $bookableItemService,
        private readonly AbstractOrderService $orderService
    ) {
        $this->workspaceProfile = $workspaceProfileProvider->getProfile();
    }

    #[Route(name: 'index', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $orders = $this->orderService->getOrdersBySeller($request, $this->workspaceProfile);
        return $this->render('@Plugin/booking/orders/index.html.twig', [
            'orders' => $orders['orders'],
            'pagination' => $orders['pagination']
        ]);
    }

    #[Route(path: '/{id}', name: 'details', methods: ['GET', 'POST'])]
    public function details(int $id, Request $request): Response
    {
        $order = $this->orderService->getOrderBySellerDetails($id, $this->workspaceProfile);
        if (!$order) {
            throw $this->createNotFoundException('O pedido solicitado não foi encontrado ou você não tem permissão para acessá-lo.');
        }

        $form = $this->createForm(OrderManagementType::class, OrderManagementData::fromOrder($order), [
            'seller' => $this->workspaceProfile,
            'pickup_addresses' => $this->workspaceProfile->getAddresses(),
            'order' => $order,
        ]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->orderService->updateOrder($form->getData(), $order->getId());
            $this->addFlash('success', 'Pedido atualizado com sucesso!');
            return $this->redirectToRoute('booking_manager.orders.details', ['id' => $order->getId()]);
        }elseif ($form->isSubmitted() && !$form->isValid()) {
            // Obter o primeiro erro do form
            $errors = $form->getErrors(true);
            $firstError = $errors->current();
            $this->addFlash('error', $firstError ? $firstError->getMessage() : 'O formulário contém erros.');
        }
        

        return $this->render("@Plugin/booking/orders/order_details.html.twig", [
            'order' => $order,
            'form' => $form
        ]);
    }

}