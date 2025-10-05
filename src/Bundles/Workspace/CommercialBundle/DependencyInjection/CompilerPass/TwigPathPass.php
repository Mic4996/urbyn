<?php

namespace App\Bundles\Workspace\CommercialBundle\DependencyInjection\CompilerPass;

use App\Bundles\Shared\DependencyInjection\Compiler\AbstractTwigPathPass;

class TwigPathPass extends AbstractTwigPathPass
{
    protected function getPath(): string
    {
        return __DIR__ . '/../../Resources/views';
    }

    protected function getNamespace(): string
    {
        return 'WorkspaceCommercial';
    }
}
