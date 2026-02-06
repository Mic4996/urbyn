<?php

namespace App\Bundles\Plugins\Booking\Security;

use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Repository\ShoppingListItemRepository;
use App\Context\AccessContext;
use App\Exception\AccessDeniedRedirectableException;
use App\Provider\UserProvider;

class ItemGuard
{
    public function __construct(
        private readonly UserProvider $userProvider,
        private readonly ShoppingListItemRepository $shoppingListItemRepository
    ) {}

    public function assertAccessible(Item $item, string $context, ?string $redirectRoute = null, array $redirectParams = []): void
    {
        $user = $this->userProvider->getUser();

        // Regra de Manager (Administração)
        if ($context === AccessContext::MANAGER) {
            $workspaceOwner = $item->getCatalog()->getBooking()->getWorkspace()->getUser();
            if (!$user || $workspaceOwner !== $user) {
                throw new AccessDeniedRedirectableException(
                    'Você não tem permissão para gerenciar este item.',
                    $redirectRoute,
                    $redirectParams
                );
            }
            return;
        }

        $booking = $item->getCatalog()->getBooking();

        // Regra Global: Se o plugin está desativado, bloqueia acesso de cliente
        if ($context === AccessContext::CLIENT && !$booking->isActive()) {
            throw new AccessDeniedRedirectableException(
                'Este serviço está temporariamente indisponível.',
                $redirectRoute
            );
        }

        // Regra de Cliente (Consumo)
        if ($context === AccessContext::CLIENT) {

            // Se o item está disponível, qualquer um vê
            if ($item->isAvailable()) {
                return;
            }

            // Se NÃO está disponível, verificamos se ele já "capturou" o item na lista de compras
            $isAccessible = $this->shoppingListItemRepository->isItemInShoppingList(
                $item, 
                $user, 
                $this->userProvider->getGuestId()
            );

            if (!$isAccessible) {
                throw new AccessDeniedRedirectableException(
                    'Este item não está mais disponível para novas reservas.',
                    $redirectRoute,
                    $redirectParams
                );
            }
        }
    }
}