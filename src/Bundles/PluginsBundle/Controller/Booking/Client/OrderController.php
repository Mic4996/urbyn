<?php

namespace App\Bundles\PluginsBundle\Controller\Booking\Client;

use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Entity\Abstracts\AbstractOrder;
use App\Repository\AbstractOrderRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Annotation\Route;

#[Route('/order', name: 'order.')]
class OrderController extends AbstractController
{
    public function __construct(
        private readonly AbstractOrderRepository $orderRepository
    ) {}

    #[Route(path: '/{orderId}/success', name: 'success', methods: ['GET'])]
    public function success(
        CommercialAccount $commercialAccount,
        int $orderId,
    ): Response {

        // Buscar o pedido (de qualquer plugin) com base no ID
        $order = $this->orderRepository->find($orderId);

        if (!$order instanceof AbstractOrder) {
            throw new NotFoundHttpException('Pedido não encontrado.');
        }

        // Verifica se pertence ao workspace correto
        $workspace = $order->getCatalog()?->getWorkspace();
        if (!$workspace || $workspace?->getHandle() !== $commercialAccount->getHandle()) {
            throw new NotFoundHttpException('Pedido não encontrado neste estabelecimento.');
        }

        return $this->render('@Plugin/booking/client/order/success.html.twig', [
            'commercialAccount' => $commercialAccount,
            'order' => $order
        ]);
    }
}