<?php

namespace App\Bundles\PluginsBundle\Security\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Context\AccessContext;
use App\Exception\AccessDeniedRedirectableException;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\Security\Core\User\UserInterface;

class BookableItemGuard
{
    public function __construct(
        private readonly Security $security,
        private readonly BookingOrderService $bookingOrderService
    ) {}

    public function assertAccessible(BookableItem $item, string $context, ?string $redirectRoute = null, array $redirectParams = []): void
    {

        /** @var UserInterface|null $user */
        $user = $this->security->getUser();

        // Regra de Acesso ao Manager
        if ($context === AccessContext::MANAGER && (!$user || $item->getCatalog()->getWorkspace()->getUser() !== $user)) {
            throw new AccessDeniedRedirectableException(
                'Você não tem permissão para acessar este item.',
                $redirectRoute,
                $redirectParams
            );
        }

        // Regra de Acesso ao Cliente
        if ($context === AccessContext::CLIENT && !$item->isAvailable()) {
            
            $isAccessible = false;
            
            // Se o item não estiver disponível, verifique se ele está no carrinho do usuário logado.
            if ($user) {
                $isAccessible = $this->bookingOrderService->inDraftOrder($item, $item->getCatalog());
            }

            // Lança exceção APENAS se não estiver disponível E não estiver no rascunho do usuário.
            if (!$isAccessible) {
                throw new AccessDeniedRedirectableException(
                    'Este item não está mais disponível.',
                    $redirectRoute,
                    $redirectParams
                );
            }
        }
    }
}