<?php

namespace App\Bundles\PluginsBundle\Security\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Exception\ResolverParamNotFoundException;
use Symfony\Bundle\SecurityBundle\Security;

class BookableItemGuard
{
    public function __construct(private Security $security) {}

    public function assertAccessible(BookableItem $item, string $context, string $redirectRoute, array $redirectParams = []): void
    {
        $user = $this->security->getUser();

        // Exemplo de regra de acesso
        if ($context === 'backend' && $item->getCatalog()->getWorkspace()->getUser() !== $user) {
            throw new ResolverParamNotFoundException(
                $redirectRoute,
                $redirectParams,
                'Você não tem permissão para acessar este item.'
            );
        }

        if ($context === 'frontend' && !$item->isAvailable()) {
            throw new ResolverParamNotFoundException(
                $redirectRoute,
                $redirectParams,
                'Este item não está mais disponível.'
            );
        }
    }
}
