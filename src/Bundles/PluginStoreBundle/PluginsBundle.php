<?php

namespace App\Bundles\PluginsBundle;

use App\Bundles\PluginsBundle\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class PluginsBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

}