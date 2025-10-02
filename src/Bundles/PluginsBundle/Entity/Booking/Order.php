<?php

namespace App\Bundles\PluginsBundle\Entity\Booking;

use App\Bundles\PluginsBundle\Enum\Booking\BookingOrderStatus;
use App\Bundles\PluginsBundle\Enum\Booking\DeliveryType;
use App\Bundles\PluginsBundle\Enum\Booking\PaymentMethod;
use App\Bundles\PluginsBundle\Repository\Booking\OrderRepository;
use App\Entity\User;
use App\Entity\UserAddress;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: OrderRepository::class)]
#[ORM\Table(name: 'plugins_booking__orders')]
class Order
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 50, enumType: BookingOrderStatus::class, options: [
        "default" => BookingOrderStatus::DRAFT
    ])]
    private BookingOrderStatus $status = BookingOrderStatus::DRAFT;

    // Catalog
    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Catalog $catalog = null;

    // User
    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $user = null;

    // --- NOVOS CAMPOS PARA CHECKOUT ---
    
    /**
     * O tipo de logística escolhido (Entrega ou Retirada), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 30, enumType: DeliveryType::class)]
    private DeliveryType $deliveryType = DeliveryType::DELIVERY;

    /**
     * O método de pagamento escolhido pelo cliente (Pix Manual, Na Entrega, etc.), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 50, enumType: PaymentMethod::class)]
    private PaymentMethod $paymentMethod = PaymentMethod::PIX_MANUAL;
    
    /**
     * O endereço de entrega que foi definido no momento da finalização do pedido.
     * Referencia o UserAddress para ter o endereço exato usado, mas pode ser nulo se for Retirada.
     */
    #[ORM\ManyToOne(targetEntity: UserAddress::class)]
    #[ORM\JoinColumn(nullable: true)] 
    private ?UserAddress $deliveryAddress = null;
    
    /**
     * Campo para armazenar observações adicionais feitas pelo cliente no checkout.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $notes = null;

    // Items do pedido
    #[ORM\OneToMany(targetEntity: OrderItem::class, mappedBy: 'order', cascade: ['persist', 'remove'])]
    private Collection $items;

    public function __construct()
    {
        $this->items = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): BookingOrderStatus
    {
        return $this->status;
    }

    public function setStatus(BookingOrderStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getCatalog(): ?Catalog
    {
        return $this->catalog;
    }

    public function setCatalog(?Catalog $catalog): static
    {
        $this->catalog = $catalog;

        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): static
    {
        $this->user = $user;

        return $this;
    }

    public function getDeliveryType(): DeliveryType
    {
        return $this->deliveryType;
    }

    public function setDeliveryType(DeliveryType $deliveryType): self
    {
        $this->deliveryType = $deliveryType;

        return $this;
    }

    public function getPaymentMethod(): PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(PaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    public function getDeliveryAddress(): ?UserAddress
    {
        return $this->deliveryAddress;
    }

    public function setDeliveryAddress(?UserAddress $deliveryAddress): self
    {
        $this->deliveryAddress = $deliveryAddress;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;

        return $this;
    }

    /**
     * @return Collection<int, OrderItem>
     */
    public function getItems(): Collection
    {
        return $this->items;
    }

    public function addItem(OrderItem $item): self
    {
        if (!$this->items->contains($item)) {
            $this->items->add($item);
            $item->setOrder($this);
        }

        return $this;
    }

    public function removeItem(OrderItem $item): self
    {
        if ($this->items->removeElement($item)) {
            if ($item->getOrder() === $this) {
                $item->setOrder(null);
            }
        }

        return $this;
    }
}