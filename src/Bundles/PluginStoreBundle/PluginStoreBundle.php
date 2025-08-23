<?php

namespace App\Bundles\PluginStoreBundle;

use App\Bundles\PluginStoreBundle\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class PluginStoreBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

}