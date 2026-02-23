<?php

namespace App\Bundles\Workspace\Commercial;

use App\Bundles\Workspace\Commercial\DependencyInjection\CommercialExtension;
use App\Bundles\Workspace\Commercial\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

final class CommercialBundle extends Bundle
{
    protected string $path = __DIR__;

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    public function getContainerExtension(): ?CommercialExtension
    {
        if (null === $this->extension) {
            $this->extension = new CommercialExtension();
        }
        return $this->extension;
    }

}