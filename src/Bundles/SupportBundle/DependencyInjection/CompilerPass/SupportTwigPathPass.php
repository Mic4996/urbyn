<?php

namespace App\Bundles\SupportBundle\DependencyInjection\CompilerPass;

use App\Bundles\Shared\DependencyInjection\Compiler\AbstractTwigPathPass;

class SupportTwigPathPass extends AbstractTwigPathPass
{
    protected function getPath(): string
    {
        return __DIR__ . '/../../Resources/views';
    }

    protected function getNamespace(): string
    {
        return 'Support';
    }
}
