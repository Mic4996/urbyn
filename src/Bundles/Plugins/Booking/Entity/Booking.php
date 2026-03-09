<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Contracts\Platform\PluginConfigurationInterface;
use App\Bundles\Core\Entity\Platform\PluginInstallation;
use App\Bundles\Core\Entity\Traits\ProductFeaturesTrait;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Plugins\Booking\Entity\Traits\BookingConfigurationTrait;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Common\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: BookingRepository::class)]
#[ORM\Table(name: 'booking')]
#[ORM\HasLifecycleCallbacks]
class Booking implements PluginConfigurationInterface
{
    use TimestampableTrait;
    use BookingConfigurationTrait;
    use ProductFeaturesTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $workspace;

    #[ORM\OneToOne(targetEntity: Catalog::class, inversedBy: 'booking', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?Catalog $catalog = null;
    
    #[ORM\OneToMany(mappedBy: 'booking', targetEntity: ShoppingList::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $shoppingLists;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isActive = false;

    #[ORM\OneToOne(targetEntity: PluginInstallation::class, cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false)]
    private PluginInstallation $installation;

    public function __construct() {
        $this->shoppingLists = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id; 
    }

    public function getWorkspace(): WorkspaceProfile { return $this->workspace; } 
    public function setWorkspace(WorkspaceProfile $workspace): self { $this->workspace = $workspace; return $this; }

    public function getCatalog(): ?Catalog { return $this->catalog; }
    public function setCatalog(?Catalog $catalog): self { $this->catalog = $catalog; return $this; }

    /**
     * @return Collection<int, ShoppingList>
     */
    public function getShoppingLists(): Collection
    {
        return $this->shoppingLists;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getInstallation(): PluginInstallation
    {
        return $this->installation;
    }

    public function setInstallation(PluginInstallation $installation): self
    {
        $this->installation = $installation;
        return $this;
    }
}
