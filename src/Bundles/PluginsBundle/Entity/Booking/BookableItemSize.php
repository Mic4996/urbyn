<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugins_booking__bookable_item_sizes')]
class BookableItemSize
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookableItem::class, inversedBy: "sizes")]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private BookableItem $item;

    #[ORM\Column(type: "string", length: 5)]
    private string $abbreviation;

    #[ORM\Column(type: "string", length: 20, nullable: true)]
    private ?string $name = null;

    public function getId(): ?int { return $this->id; }
    public function getItem(): BookableItem { return $this->item; }
    public function setItem(BookableItem $item): self { $this->item = $item; return $this; }
    public function getName(): ?string { return $this->name; }
    public function getAbbreviation(): string { return $this->abbreviation; }
    public function setName(?string $name): self {
         $this->name = ucfirst(strtolower($name)); 
         return $this; 
    }
    public function setAbbreviation(string $abbreviation): self { 
        $this->abbreviation = strtoupper($abbreviation); 
        return $this; 
    }
}
