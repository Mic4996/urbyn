<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

interface PluginDataInterface
{
    public const DATA_TYPE_IMAGE = 'image';

    /**
     * Limpa todos os dados de negócio relacionados a este plugin.
     * Esta lógica será executada quando o plugin for desinstalado.
     */
    public function clearData(EntityManagerInterface $entityManager, WorkspaceProfileInterface $profile): void;

    public function getDataPath(string $dataType): string;
    public function getDataConfig(string $dataType): array;
}
