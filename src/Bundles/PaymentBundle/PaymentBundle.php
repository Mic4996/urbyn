<?php

namespace App\Bundles\PaymentBundle;

use App\Bundles\PaymentBundle\DependencyInjection\CompilerPass\TwigPathPass;
use App\Bundles\PaymentBundle\DependencyInjection\PaymentBundleExtension;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle; 

class PaymentBundle extends Bundle 
{
    protected string $path = __DIR__;

    // Este método já existia e está perfeito.
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);
        $container->addCompilerPass(new TwigPathPass());
    }

    // Adicione este novo método.
    public function getContainerExtension(): ?PaymentBundleExtension
    {
        // O getAlias() do nosso PaymentBundleExtension é usado se já não tiver sido definido
        if (null === $this->extension) {
            $this->extension = new PaymentBundleExtension();
        }
        return $this->extension;
    }
}