<?php

namespace App\Bundles\Core;

use App\Bundles\Core\DependencyInjection\CompilerPass\TwigPathPass;
use App\Bundles\Core\DependencyInjection\CoreExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle; 

class Core extends Bundle 
{
    protected string $path = __DIR__;

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    public function getContainerExtension(): ?CoreExtension
    {
        if (null === $this->extension) {
            $this->extension = new CoreExtension();
        }
        return $this->extension;
    }
}