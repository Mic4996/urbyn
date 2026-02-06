<?php

namespace App\Twig;

use App\Bundles\Core\Context\Workspace\ProfileContext;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class Globals extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly ProfileContext $workspaceProfileContext
    ) {
    }

    /**
     * Centraliza as globais do Workspace e as configurações do Plugin
     */
    public function getGlobals(): array
    {
        return $this->workspaceProfileContext->getContext();
    }
}