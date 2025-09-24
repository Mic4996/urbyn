<?php

namespace App\Bundles\PluginsBundle;

use App\Bundles\PluginsBundle\DependencyInjection\CompilerPass\TwigPathPass;
use App\Bundles\PluginsBundle\DependencyInjection\PluginsBundleExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

class PluginsBundle extends Bundle {

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    // Adicione este novo método.
    public function getContainerExtension(): ?PluginsBundleExtension
    {
        if (null === $this->extension) {
            $this->extension = new PluginsBundleExtension();
        }
        return $this->extension;
    }
}