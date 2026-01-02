<?php
namespace App\Twig;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Workspace\Context\WorkspaceProfileContext;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class Globals extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly WorkspaceProfileContext $workspaceProfileContext,
        private readonly BookingConfig $bookingConfig
    ) {
    }

    /**
     * Centraliza as globais do Workspace e as configurações do Plugin
     */
    public function getGlobals(): array
    {
        // Pega o contexto padrão (perfil, workspace atual, etc)
        $context = $this->workspaceProfileContext->getContext();

        // Adiciona as configurações do Booking ao array global
        $context['booking_config'] = $this->bookingConfig;

        return $context;
    }
}