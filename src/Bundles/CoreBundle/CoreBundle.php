<?php

namespace App\Bundles\CoreBundle;

use App\Bundles\CoreBundle\DependencyInjection\CompilerPass\TwigPathPass;
use App\Bundles\CoreBundle\DependencyInjection\CoreBundleExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle; 

class CoreBundle extends Bundle 
{
    protected string $path = __DIR__;

    // Este método já existia e está perfeito.
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    // Adicione este novo método.
    public function getContainerExtension(): ?CoreBundleExtension
    {
        // O getAlias() do nosso CoreBundleExtension é usado se já não tiver sido definido
        if (null === $this->extension) {
            $this->extension = new CoreBundleExtension();
        }
        return $this->extension;
    }
}