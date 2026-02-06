<?php

namespace App\Bundles\Plugins\Booking\Entity;

use App\Bundles\Core\Entity\Contract\SizeableInterface;
use App\Bundles\Core\Entity\Traits\Item\SizeTrait;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'plugins_booking__item_sizes')]
class ItemSize implements SizeableInterface
{
    use SizeTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Item::class, inversedBy: "sizes")]
    #[ORM\JoinColumn(nullable: false, onDelete: "CASCADE")]
    private Item $item;

    public function getId(): ?int { return $this->id; }
    public function getItem(): Item { return $this->item; }
    public function setItem(Item $item): self { $this->item = $item; return $this; }
}
