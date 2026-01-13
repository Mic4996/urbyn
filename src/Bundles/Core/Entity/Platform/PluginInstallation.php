<?php

namespace App\Bundles\Core\Entity\Platform;

use App\Bundles\Core\Repository\Platform\PluginInstallationRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginInstallationRepository::class)]
#[ORM\HasLifecycleCallbacks]
#[ORM\Table(name: "feature__plugins__instalations")]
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

    /**
     * Data do último pagamento da fatura com este plugin.
     * Usada para calcular o valor proporcional devido desde o último ciclo de cobrança.
     */
    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'lastPaymentAt', nullable: true)]
    private ?\DateTimeImmutable $lastPaymentAt = null;
    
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

    public function getLastPaymentAt(): ?\DateTimeImmutable
    {
        return $this->lastPaymentAt;
    }
    
    public function setLastPaymentAt(?\DateTimeImmutable $lastPaymentAt): self
    {
        $this->lastPaymentAt = $lastPaymentAt;

        return $this;
    }
    
    /**
     * Retorna a cobrança estimada em centavos com base no tempo de uso.
     * Assume uma base de 30 dias por mês para o cálculo pro-rata.
     */
    public function getEstimatedDueInCents(): int
    {
        // Define o ponto de partida do cálculo.
        // Se a data do último pagamento existir, usa ela. Caso contrário, usa a data de instalação.
        $startDate = $this->getLastPaymentAt() ?? $this->getInstalledAt();
        
        // Se a data de início não estiver definida, não há custo.
        if (!$startDate) {
            return 0;
        }

        $now = new \DateTimeImmutable();
        
        // Calcula a diferença em segundos
        $timeDifference = $now->getTimestamp() - $startDate->getTimestamp();
        
        // Assume 30 dias por mês para cálculo pro-rata
        $secondsInMonth = 30 * 24 * 60 * 60;
        
        $monthlyCost = $this->getPlugin()->getUnitAmount();
        
        // Calcula o custo proporcional em centavos
        $estimatedCost = ($monthlyCost / $secondsInMonth) * $timeDifference;
        
        return (int) round($estimatedCost);
    }
    
    /**
     * Retorna true se houver um valor a ser cobrado (maior ou igual a 1 centavo).
     */
    public function hasDue(): bool
    {
        return $this->getEstimatedDueInCents() >= 1;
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