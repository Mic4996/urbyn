<?php

namespace App\Twig;

use App\Bundles\Workspace\AppBusinessBundle\Context\BusinessContext;
use Twig\Extension\AbstractExtension;
use Twig\Extension\GlobalsInterface;

class Globals extends AbstractExtension implements GlobalsInterface
{
    public function __construct(
        private readonly BusinessContext $businessContext,
    ) {
    }

    /**
     * Define as variáveis globais que estarão disponíveis em todos os templates Twig.
     */
    public function getGlobals(): array
    {
        return $this->businessContext->getContext();
    }
}
