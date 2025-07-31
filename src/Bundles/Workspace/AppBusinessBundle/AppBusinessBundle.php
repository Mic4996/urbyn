<?php

namespace App\Bundles\Workspace\AppBusinessBundle;

use App\Bundles\Workspace\AppBusinessBundle\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class AppBusinessBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

}