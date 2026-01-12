<?php

namespace App\Bundles\Core\DependencyInjection\Compiler;

use App\Bundles\Core\DependencyInjection\Compiler\AbstractTwigPathPass;

class TwigPathPass extends AbstractTwigPathPass
{
    protected function getPath(): string
    {
        return __DIR__ . '/../../Resources/views';
    }

    protected function getNamespace(): string
    {
        return 'Core';
    }
}
