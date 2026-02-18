<?php

namespace App\Bundles\OrderBundle;

use App\Bundles\OrderBundle\DependencyInjection\OrderBundleExtension;
use App\Bundles\PaymentBundle\DependencyInjection\CompilerPass\TwigPathPass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle; 

class OrderBundle extends Bundle 
{
    protected string $path = __DIR__;

    // Este método já existia e está perfeito.
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    // Adicione este novo método.
    public function getContainerExtension(): ?OrderBundleExtension
    {
        // O getAlias() do nosso OrderBundleExtension é usado se já não tiver sido definido
        if (null === $this->extension) {
            $this->extension = new OrderBundleExtension();
        }
        return $this->extension;
    }
}