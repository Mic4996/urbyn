<?php

namespace App\Bundles\SupportBundle;

use App\Bundles\SupportBundle\DependencyInjection\CompilerPass\SupportTwigPathPass;
use App\Bundles\SupportBundle\DependencyInjection\SupportExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle; 

class SupportBundle extends Bundle 
{
    // Este método já existia e está perfeito.
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new SupportTwigPathPass());
    }

    // Adicione este novo método.
    public function getContainerExtension(): ?SupportExtension
    {
        // O getAlias() do nosso SupportExtension é usado se já não tiver sido definido
        if (null === $this->extension) {
            $this->extension = new SupportExtension();
        }
        return $this->extension;
    }
}