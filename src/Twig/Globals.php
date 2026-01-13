<?php
namespace App\Twig;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Core\Context\Workspace\ProfileContext;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class Globals extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ProfileContext $workspaceProfileContext,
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