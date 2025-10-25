<?php

namespace App\Service;

use App\Entity\Abstracts\AbstractOrder;
use App\Entity\User;
use App\Helper\RequestHelper;
use App\Provider\UserProvider;
use App\Repository\AbstractOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;

class PurchasesService
{
    private ?User $user = null;

    public function __construct(
        private readonly AbstractOrderRepository $orderRepository,
        private readonly EntityManagerInterface $em,
        private readonly UserProvider $userProvider
    ) {
        $this->user = $userProvider->getUser();
    }

    public function getOrderDetails(int $id): ?AbstractOrder
    {
        if (!$this->user) {
            return null;
        }

        $order = $this->orderRepository->find($id);

        // Verifica se o pedido existe e pertence ao usuário autenticado
        if (!$order || $order->getUser()->getId() !== $this->user->getId()) {
            return null;
        }

        return $order;
    }

    public function getPurchases(Request $request): array
    {
        if (!$this->user) {
            return ['items' => [], 'pagination' => []];
        }

        $pagination = RequestHelper::getPagination($request);
        $limitRows = $pagination['limitRows'];
        $currentPage = $pagination['currentPage'];
        
        // Chama o repositório para obter os dados brutos.
        $result = $this->orderRepository->getPurchases(
            $this->user, 
            $currentPage, 
            $limitRows
        );

        // Calcula o total de páginas e enriquece os dados de paginação.
        $pagination['totalRows'] = $result['totalRows'];
        $pagination['totalPages'] = $result['totalPages'];

        // Junta os resultados com os metadados de paginação e retorna.
        return array_merge($result, ['pagination' => $pagination]);
    }
}