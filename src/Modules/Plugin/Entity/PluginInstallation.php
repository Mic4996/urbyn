<?php

namespace App\Modules\Plugin\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Modules\Plugin\Repository\PluginInstallationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginInstallationRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: "modules__plugins__instalations")]
class PluginInstallation
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;
    
    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, inversedBy: 'pluginInstallations')]
    #[ORM\JoinColumn(name: 'profile_id', referencedColumnName: 'id', nullable: false)]
    private WorkspaceProfile $workspaceProfile;

    /**
     * Referência ao plugin instalado.
     */
    #[ORM\ManyToOne(targetEntity: Plugin::class)]
    #[ORM\JoinColumn(name: 'plugin_id', referencedColumnName: 'id', nullable: false)]
    private Plugin $plugin;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'installedAt')]
    private \DateTimeImmutable $installedAt;
    
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTimeImmutable();
        $this->installedAt = $now;
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Define o perfil que instalou o plugin.
     * 
     * @param WorkspaceProfile $workspaceProfile
     * @return self
     */
    public function setWorkspaceProfile(WorkspaceProfile $workspaceProfile): self
    {
        $this->workspaceProfile = $workspaceProfile;
        return $this;
    }

    /**
     * Retorna o id do perfil.
     * 
     * @return WorkspaceProfile
     */
    public function getWorkspaceProfile(): WorkspaceProfile
    {
        return $this->workspaceProfile;
    }

    /**
     * Define o plugin instalado.
     * 
     * @param Plugin $plugin
     * @return self
     */
    public function setPlugin(Plugin $plugin): self
    {
        $this->plugin = $plugin;
        return $this;
    }

    /**
     * Retorna o plugin instalado.
     * 
     * @return Plugin
     */
    public function getPlugin(): Plugin
    {
        return $this->plugin;
    }


    public function setInstalledAt(\DateTimeImmutable $installedAt): self
    {
        $this->installedAt = $installedAt;
        return $this;
    }

    /**
     * Retorna a data de instalação do plugin.
     * 
     * @return \DateTimeImmutable|string a data em formato de tempo ou string formatada como 'd/m/Y'
     */
    public function getInstalledAt(bool $formatted = false): \DateTimeImmutable|string
    {
        if ($formatted) {
            return $this->installedAt->format('d/m/Y');
        }
        return $this->installedAt;
    }

}