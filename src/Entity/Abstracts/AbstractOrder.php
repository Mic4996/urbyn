<?php

namespace App\Entity\Abstracts;

use App\Bundles\Core\Contracts\Order\OrderInterface;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Enum\OrderStatus;
use App\Entity\User;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Repository\AbstractOrderRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use App\Entity\Abstracts\Traits\{
    OrderCustomerTrait, 
    OrderPaymentTrait, 
    OrderPricingTrait
};
#[ORM\Entity(repositoryClass: AbstractOrderRepository::class)]
#[ORM\Table(name: 'orders')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'order_type', type: 'string')]
#[ORM\DiscriminatorMap([
    'booking' => BookingOrder::class,
])]
#[ORM\HasLifecycleCallbacks]
abstract class AbstractOrder implements OrderInterface
{
    use TimestampableEntity, OrderCustomerTrait, OrderPaymentTrait, OrderPricingTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(name: 'order_status', length: 50, enumType: OrderStatus::class, options: ["default" => OrderStatus::DRAFT])]
    protected OrderStatus $status = OrderStatus::DRAFT;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?User $user = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?WorkspaceProfile $seller = null;

    #[ORM\Column(type: 'string', length: 180)]
    protected string $sellerName;

    /**
     * O tipo de logística escolhido (Entrega ou Retirada), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 30, enumType: DeliveryType::class, nullable: true)]
    protected ?DeliveryType $deliveryType = null;
    
    /**
     * O fluxo de pagamento escolhido pelo cliente (Online via Gateway ou Na Entrega), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 50, enumType: PaymentFlow::class, nullable: true)]
    protected ?PaymentFlow $paymentFlow = null;

    /**
     * Nome do metodo de pagamento que sera usado no fluxo seja online ou delivery (ex: pix, dinheiro)
     */
    #[ORM\Column(type: 'string', length: 50, nullable: true)]
    protected ?string $paymentMethod = null;

    /**
     * Data/Hora de INÍCIO do agendamento ou prevista para entrega ou retirada do pedido.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?\DateTimeInterface $scheduledAt = null;

    /**
     * Data/Hora de TÉRMINO do agendamento
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?\DateTimeInterface $scheduledEndAt = null;
    
    /**
     * Campo para armazenar observações adicionais feitas pelo cliente no checkout.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $notes = null;

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    protected int $itemsCount = 0;

    public function __construct()
    {
        $this->initializeOrderPayments(); // Inicializa as coleções da Trait
    }

    #[ORM\PrePersist]
    #[ORM\PreUpdate]
    public function syncOrderMetadata(): void
    {
        // Sempre que o pedido for salvo ou editado, ele atualiza a contagem
        $this->refreshItemsCount();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): OrderStatus
    {
        return $this->status;
    }

    public function setStatus(OrderStatus $status): static
    {
        $this->status = $status;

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

    public function getSeller(): ?WorkspaceProfile
    {
        return $this->seller;
    }

    public function setSeller(?WorkspaceProfile $seller): self
    {
        $this->seller = $seller;
        return $this;
    }

    public function getSellerName(): string
    {
        return $this->sellerName;
    }

    public function setSellerName(string $sellerName): static
    {
        $this->sellerName = $sellerName;

        return $this;
    }

    public function getDeliveryType(): ?DeliveryType
    {
        return $this->deliveryType;
    }

    public function setDeliveryType(?DeliveryType $deliveryType): self
    {
        $this->deliveryType = $deliveryType;

        return $this;
    }

    public function getPaymentFlow(): ?PaymentFlow
    {
        return $this->paymentFlow;
    }

    public function setPaymentFlow(?PaymentFlow $paymentFlow): self
    {
        $this->paymentFlow = $paymentFlow;

        return $this;
    }

    public function getPaymentMethod(): ?string
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?string $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getScheduledAt(): ?\DateTimeInterface
    {
        return $this->scheduledAt;
    }

    public function setScheduledAt(?\DateTimeInterface $scheduledAt): static
    {
        $this->scheduledAt = $scheduledAt;

        return $this;
    }

    public function getScheduledEndAt(): ?\DateTimeInterface
    {
        return $this->scheduledEndAt;
    }

    public function setScheduledEndAt(?\DateTimeInterface $scheduledEndAt): static
    {
        $this->scheduledEndAt = $scheduledEndAt;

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

    // Forçamos as classes filhas a dizerem suas rotas
    abstract public function getManagerDetailRoute(): string;

    public function getClientDetailRoute(): string
    {
        return 'user.purchases.details';
    }

}
