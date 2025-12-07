<?php

namespace App\Command\Setup;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Serviço de registro que coleta todos os módulos de Setup através do autowiring.
 */
class SetupRegistry
{

    /**
     * @var array<SetupModuleInterface>
     */
    private array $modulesMap = [];

    /**
     * @param iterable<SetupModuleInterface> $modules
     */
    public function __construct(
        #[AutowireIterator(tag: 'setup.module')]
        private iterable $modules
    ) {
        foreach ($modules as $module) {
            $this->modulesMap[] = $module;
        }
    }
    
    /**
     * Retorna todos os módulos.
     *
     * @return SetupModuleInterface[]
     */
    public function getModules(): array
    {
        return $this->modulesMap;
    }
}