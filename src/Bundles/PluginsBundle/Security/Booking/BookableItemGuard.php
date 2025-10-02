<?php

namespace App\Bundles\PluginsBundle\Security\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Service\Booking\BookingOrderService;
use App\Exception\ResolverParamNotFoundException;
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
        
        if ($redirectRoute === null) {
            throw new HttpException(
                404,
                'O item reservável não foi encontrado ou não está acessível.'
            );
        }

        /** @var UserInterface|null $user */
        $user = $this->security->getUser();

        // Regra de Acesso ao Backend (Permanece inalterada)
        if ($context === 'backend' && (!$user || $item->getCatalog()->getWorkspace()->getUser() !== $user)) {
            throw new ResolverParamNotFoundException(
                $redirectRoute,
                $redirectParams,
                'Você não tem permissão para acessar este item.'
            );
        }

        // Regra de Acesso ao Frontend (Ajustada para o seu requisito)
        if ($context === 'frontend' && !$item->isAvailable()) {
            
            $isAccessible = false;
            
            // Se o item não estiver disponível, verifique se ele está no carrinho do usuário logado.
            if ($user) {
                $isAccessible = $this->bookingOrderService->inDraftOrder($item, $item->getCatalog());
            }

            // Lança exceção APENAS se não estiver disponível E não estiver no rascunho do usuário.
            if (!$isAccessible) {
                throw new ResolverParamNotFoundException(
                    $redirectRoute,
                    $redirectParams,
                    'Este item não está mais disponível.'
                );
            }
        }
    }
}