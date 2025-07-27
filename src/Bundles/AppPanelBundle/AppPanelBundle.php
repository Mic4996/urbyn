<?php

namespace App\Bundles\AppPanelBundle;

use App\Bundles\AppPanelBundle\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AppPanelBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }
}