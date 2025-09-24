<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use App\Bundles\PluginsBundle\Enum\Booking\UnitType;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: BookableItemRepository::class)]
#[ORM\Table(name: 'plugins_booking__bookable_item')]
class BookableItem
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Catalog::class, inversedBy: 'items')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Catalog $catalog = null;

    #[ORM\Column(type: Types::STRING, name: 'name', length: 255)]
    private ?string $name = null;

    #[ORM\Column(type: Types::TEXT, name: 'description', nullable: true, length: 200)]
    private ?string $description = null;

    #[ORM\Column(type: Types::STRING, name: 'image_path', length: 255, nullable: true)]
    private ?string $imagePath = null;

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 3, name: 'quantity_available', options: ["default" => '0.000'])]
    private string $quantityAvailable = '0.000';

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 3, name: 'min_quantity', options: ["default" => '0.000'])]
    private string $minQuantity = '0.000';

    #[ORM\Column(type: Types::DECIMAL, precision: 8, scale: 3, name: 'max_quantity', options: ["default" => '0.000'])]
    private string $maxQuantity = '0.000';
    
    #[ORM\Column(enumType: UnitType::class)]
    private ?UnitType $unitType = null;

    #[ORM\Column(type: Types::DECIMAL, name: 'unit_amount', precision: 8, scale: 2, options: ["default" => '0.00'])]
    private string $unitAmount = '0.00';

    #[ORM\Column(type: Types::BOOLEAN, name: 'is_available', options: ["default" => true])]
    private $isAvailable = true;

    #[ORM\Column(type: Types::BOOLEAN, name: 'is_available_for_pickup', options: ["default" => true])]
    private $isAvailableForPickup = true;

    #[ORM\Column(type: Types::BOOLEAN, name: 'is_available_for_delivery', options: ["default" => true])]
    private $isAvailableForDelivery = true;

    #[ORM\Column(type: Types::DECIMAL, name: 'delivery_fee', precision: 8, scale: 2, options: ["default" => '0.00'])]
    private string $deliveryFee = '0.00';

    #[ORM\Column(type: Types::DATETIME_MUTABLE, name: 'pickup_delivery_schedule')]
    private ?\DateTimeInterface $pickupDeliverySchedule = null;

    #[ORM\OneToMany(mappedBy: "item", targetEntity: BookableItemColor::class, cascade: ["persist", "remove"], orphanRemoval: true)]
    private iterable $colors;

    #[ORM\OneToMany(mappedBy: "item", targetEntity: BookableItemSize::class, cascade: ["persist", "remove"], orphanRemoval: true)]
    private iterable $sizes;

    public function __construct()
    {
        $this->colors = new ArrayCollection();
        $this->sizes = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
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

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): static
    {
        $this->description = $description;

        return $this;
    }

    public function getImagePath(): ?string
    {
        return $this->imagePath;
    }

    public function getDisplayImage(): ?string
    {
        return $this->imagePath ? '/uploads/' . $this->imagePath : $this->imagePath;
    }

    public function setImagePath(?string $imagePath): static
    {
        $this->imagePath = $imagePath;

        return $this;
    }

    public function getQuantityAvailable(): float|string
    {
        if($this->unitType === UnitType::UNIT){
            return (float)$this->quantityAvailable;
        }
        
        return $this->quantityAvailable;
    }

    public function setQuantityAvailable(float $quantityAvailable): static
    {
        $this->quantityAvailable = (string)$quantityAvailable;

        return $this;
    }

    public function getMinQuantity(): float|string
    {
        if($this->unitType === UnitType::UNIT){
            return (float)$this->minQuantity;
        }
        
        return $this->minQuantity;
    }

    public function setMinQuantity(float $minQuantity): self
    {
        $this->minQuantity = (string)$minQuantity;
        return $this;
    }

    public function getMaxQuantity(): float|string
    {
        if($this->unitType === UnitType::UNIT){
            return (float)$this->maxQuantity;
        }
        
        return $this->maxQuantity;
    }

    public function setMaxQuantity(float $maxQuantity): self
    {
        $this->maxQuantity = (string)$maxQuantity;
        return $this;
    }

    public function getUnitType(): ?UnitType
    {
        return $this->unitType;
    }

    public function setUnitType(UnitType $unitType): static
    {
        $this->unitType = $unitType;

        return $this;
    }

    public function getUnitAmount(): string
    {
        return number_format((float)$this->unitAmount, 2, '.', '');
    }

    public function getFormattedUnitAmount(): string 
    {
        return number_format((float)$this->unitAmount, 2, ',', '.');
    }

    public function setUnitAmount(float $unitAmount): static
    {
        $this->unitAmount = (string)$unitAmount;

        return $this;
    }

    public function isAvailable(): bool
    {
        return $this->isAvailable;
    }

    public function setIsAvailable(bool $isAvailable): self
    {
        $this->isAvailable = $isAvailable;
        return $this;
    }

    public function isAvailableForPickup(): bool
    {
        return $this->isAvailableForPickup;
    }

    public function setIsAvailableForPickup(bool $isAvailableForPickup): self
    {
        $this->isAvailableForPickup = $isAvailableForPickup;
        return $this;
    }

    public function isAvailableForDelivery(): bool
    {
        return $this->isAvailableForDelivery;
    }

    public function setIsAvailableForDelivery(bool $isAvailableForDelivery): self
    {
        $this->isAvailableForDelivery = $isAvailableForDelivery;
        return $this;
    }

    public function getDeliveryFee(): string
    {
        return number_format((float)$this->deliveryFee, 2, '.', '');
    }

    public function setDeliveryFee(float $deliveryFee): self
    {
        $this->deliveryFee = (string)$deliveryFee;
        return $this;
    }

    public function getPickupDeliverySchedule(): ?\DateTimeInterface
    {
        return $this->pickupDeliverySchedule;
    }

    public function setPickupDeliverySchedule(?\DateTimeInterface $pickupDeliverySchedule): self
    {
        $this->pickupDeliverySchedule = $pickupDeliverySchedule;
        return $this;
    }

    public function getColors(): Collection
    {
        return $this->colors;
    }

    public function addColor(BookableItemColor $color): self
    {
        if (!$this->colors->contains($color)) {
            $this->colors->add($color);
        }
        return $this;
    }

    public function removeColor(BookableItemColor $color): self
    {
        $this->colors->removeElement($color);
        return $this;
    }

    public function getSizes(): Collection
    {
        return $this->sizes;
    }

    public function addSize(BookableItemSize $size): self
    {
        if (!$this->sizes->contains($size)) {
            $this->sizes->add($size);
        }
        return $this;
    }

    public function removeSize(BookableItemSize $size): self
    {
        $this->sizes->removeElement($size);
        return $this;
    }

}
