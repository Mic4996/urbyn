<?php

namespace App\Bundles\PaymentBundle\Command\Registry;

use App\Bundles\PaymentBundle\Command\StripeSetupModuleInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class StripeSetupRegistry
{
    /**
     * @var array<StripeSetupModuleInterface>
     */
    private array $modulesMap = [];

    /**
     * @param iterable<StripeSetupModuleInterface> $modules
     */
    public function __construct(
        #[AutowireIterator(tag: 'stripe.setup.module')]
        private iterable $modules
    ) {
        foreach ($modules as $module) {
            $this->modulesMap[] = $module;
        }
    }
    
    /**
     * Retorna todos os módulos de configuração do Stripe.
     *
     * @return StripeSetupModuleInterface[]
     */
    public function getModules(): array
    {
        return $this->modulesMap;
    }
}
