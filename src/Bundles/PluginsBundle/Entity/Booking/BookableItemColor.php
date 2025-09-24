<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugins_booking__bookable_item_colors')]
class BookableItemColor
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: BookableItem::class, inversedBy: "colors")]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private BookableItem $item;

    #[ORM\Column(type: "string", length: 50)]
    private string $name;

    #[ORM\Column(type: "string", length: 7, nullable: true)]
    private ?string $hex = null; // Ex: #FF0000

    public function getId(): ?int { return $this->id; }
    public function getItem(): BookableItem { return $this->item; }
    public function setItem(BookableItem $item): self { $this->item = $item; return $this; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): self {
         $this->name = ucfirst(strtolower($name)); 
         return $this; 
    }
    public function getHex(): ?string { return $this->hex; }
    public function setHex(?string $hex): self { $this->hex = $hex; return $this; }
}
