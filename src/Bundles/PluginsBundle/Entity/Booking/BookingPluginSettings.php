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

    #[ORM\Column(type: Types::DECIMAL, name: 'delivery_fee', precision: 8, scale: 2, options: ["default" => '0.00'])]
    private string $deliveryFee = '0.00';

    #[ORM\Column(type: Types::DECIMAL, name: 'minimum_order_value', precision: 8, scale: 2, options: ["default" => '0.00'])]
    private string $minimumOrderValue = '0.00';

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

    public function isDeliveryFeeValidAndPositive(): bool {
        return is_numeric($this->deliveryFee) && (float)$this->deliveryFee >= 0.01;
    }

    public function getDeliveryFee(): string
    {
        return number_format((float)$this->deliveryFee, 2, '.', '');
    }

    public function setDeliveryFee(string $deliveryFee): self
    {
        $this->deliveryFee = $deliveryFee;
        return $this;
    }
    
    /**
     * Retorna o valor mínimo do pedido como string de float (ex: "50.00").
     */
    public function getMinimumOrderValue(): string
    {
        return number_format((float)$this->minimumOrderValue, 2, '.', '');
    }

    /**
     * Define o valor mínimo do pedido.
     */
    public function setMinimumOrderValue(string $minimumOrderValue): self
    {
        $this->minimumOrderValue = $minimumOrderValue;
        return $this;
    }
    
    /**
     * Verifica se o valor mínimo do pedido está definido e é maior que zero.
     */
    public function hasMinimumOrderValue(): bool
    {
        return (float)$this->minimumOrderValue > 0.00;
    }
}
