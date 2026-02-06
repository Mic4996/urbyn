<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Entity\Contract\ColorableInterface;
use App\Bundles\Core\Entity\Traits\Item\ColorTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugins_booking__item_colors')]
class ItemColor implements ColorableInterface
{
    use ColorTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Item::class, inversedBy: "colors")]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private Item $item;

    public function getId(): ?int { return $this->id; }
    public function getItem(): Item { return $this->item; }
    public function setItem(Item $item): self { $this->item = $item; return $this; }
}
