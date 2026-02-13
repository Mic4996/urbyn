<?php

namespace App\Bundles\Core\Entity\Order;

use App\Bundles\Core\Enum\Order\AdjustmentType;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'order_adjustments')]
class OrderAdjustment {

    #[ORM\Id] 
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $amount;

    #[ORM\Column(type: Types::STRING, enumType: AdjustmentType::class)]
    private AdjustmentType $type;

    #[ORM\Column(type: Types::STRING, length: 180)]
    private string $description;

    #[ORM\ManyToOne(targetEntity: AbstractOrder::class, inversedBy: 'adjustments')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private AbstractOrder $order;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getAmount(): int
    {
        return $this->amount;
    }

    public function setAmount(int $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getType(): AdjustmentType
    {
        return $this->type;
    }

    public function setType(AdjustmentType $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getOrder(): AbstractOrder
    {
        return $this->order;
    }

    public function setOrder(AbstractOrder $order): self
    {
        $this->order = $order;
        return $this;
    }

    /**
     * Retorna o valor real do ajuste (positivo ou negativo) para cálculos
     */
    public function getCalculatedAmount(): int
    {
        return $this->amount * $this->type->getMultiplier();
    }
    
}