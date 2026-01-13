<?php

namespace App\Bundles\Workspace\Commercial;

use App\Bundles\Workspace\Commercial\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class CommercialBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

}