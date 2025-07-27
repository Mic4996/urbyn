<?php

namespace App\Bundles\Shared\DependencyInjection\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

abstract class AbstractTwigPathPass implements CompilerPassInterface
{
    abstract protected function getPath(): string;

    abstract protected function getNamespace(): string;

    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('twig.loader.native_filesystem')) {
            return;
        }

        $definition = $container->getDefinition('twig.loader.native_filesystem');

        $definition->addMethodCall('addPath', [
            $this->getPath(),
            $this->getNamespace(),
        ]);
    }
}
