<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use App\Bundles\PluginsBundle\Repository\Booking\BookingPluginSettingsRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: BookingPluginSettingsRepository::class)]
#[ORM\Table(name: 'plugins_booking__settings')]
class BookingPluginSettings
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Catalog::class, inversedBy: 'settings')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Catalog $catalog = null;

    #[ORM\Column(type: Types::BOOLEAN, name: 'has_colors', options: ["default" => false])]
    private bool $hasColors = false;

    #[ORM\Column(type: Types::BOOLEAN, name: 'has_sizes', options: ["default" => false])]
    private bool $hasSizes = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getHasColors(): bool
    {
        return $this->hasColors;
    }

    public function setHasColors(bool $hasColors): self
    {
        $this->hasColors = $hasColors;
        return $this;
    }

    public function getHasSizes(): bool
    {
        return $this->hasSizes;
    }

    public function setHasSizes(bool $hasSizes): self
    {
        $this->hasSizes = $hasSizes;
        return $this;
    }

    public function getCatalog(): ?Catalog
    {
        return $this->catalog;
    }

    public function setCatalog(?Catalog $catalog): self
    {
        $this->catalog = $catalog;
        return $this;
    }
    
}
