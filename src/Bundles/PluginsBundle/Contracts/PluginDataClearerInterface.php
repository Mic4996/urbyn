<?php

namespace App\Bundles\PluginsBundle\Contracts;

use Doctrine\ORM\EntityManagerInterface;

interface PluginDataClearerInterface
{
    /**
     * Limpa todos os dados de negócio relacionados a este plugin.
     * Esta lógica será executada quando o plugin for desinstalado.
     */
    public function clearPluginData(EntityManagerInterface $entityManager): void;
}
