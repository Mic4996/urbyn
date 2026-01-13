<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;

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

    /**
     * Retorna o nome da rota para o painel do plugin (manager).
     */
    public function getManagerRouteName(): string;

    /**
     * Retorna os parâmetros necessários para gerar a rota do painel.
     */
    public function getManagerRouteParams(WorkspaceProfileInterface $profile): array;
}
