<?php

namespace App\Bundles\Core\Contracts\Workspace\Plugin;

use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Enum\ProfileType;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Interface que todos os plugins devem implementar para serem descobertos pelo sistema.
 */
interface PluginKernelInterface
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
     */
    public function getType(): ProfileType;

    /**
     * Provisiona os dados iniciais necessários para o funcionamento do plugin
     * logo após a instalação ser persistida no banco.
     */
    public function provisionData(EntityManagerInterface $em, PluginInstallation $installation): void;

    /**
     * Limpa todos os dados, arquivos físicos e configurações do plugin 
     * antes da remoção da instalação.
     */
    public function clearData(EntityManagerInterface $em, WorkspaceProfile $profile): void;
}
