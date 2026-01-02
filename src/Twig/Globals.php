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
        return array_merge(
            $this->workspaceProfileContext->getContext(),
            ['booking_config' => $this->bookingConfig] // BookingConfig é leve, apenas lê ParameterBag
        );
    }
}