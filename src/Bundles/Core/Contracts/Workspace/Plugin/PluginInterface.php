<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Interface que todos os plugins devem implementar para serem descobertos pelo sistema.
 */
interface PluginInterface
{
    /**
     * Retorna o identificador único do plugin.
     * @return string
     */
    public function getIdentifier(): string;


    /**
     * Retorna o nome amigável do plugin.
     * @return string
     */
    public function getLabel(): string;

    /**
     * Retorna uma breve descrição do plugin.
     * @return string
     */
    public function getDescription(): string;

    /**
     * Retorna o preço do plugin em centavos.
     * @return int
     */
    public function getUnitAmount(): int;

    /**
     * Retorna um array de strings descrevendo os recursos do plugin.
     * @return string[]
     */
    public function getFeatures(): array;

    /**
     * Retorna o tipo de plugin (ex: 'commercial', 'affiliate').
     * @return string
     */
    public function getType(): string;

    public function clearData(EntityManagerInterface $em, WorkspaceProfileInterface $profile): void;
}
