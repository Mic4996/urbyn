<?php

namespace App\Entity\Abstracts;

use App\Bundles\Core\Contracts\Order\OrderInterface;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Enum\OrderStatus;
use App\Entity\User;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\Core\Enum\Order\ScheduleType;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Common\Traits\TimestampableTrait;
use App\Repository\AbstractOrderRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use App\Entity\Abstracts\Traits\{
    OrderCustomerTrait, 
    OrderLogTrait, 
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
    use TimestampableTrait, OrderCustomerTrait, OrderLogTrait, OrderPricingTrait;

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

    #[ORM\Column(type: 'string', length: 50, nullable: true, enumType: PaymentMethod::class, options: ['comment' => 'Payment Method Enum'])]
    protected ?PaymentMethod $paymentMethod = null;

    #[ORM\Column(type: 'string', length: 20, enumType: ScheduleType::class, nullable: true)]
    protected ?ScheduleType $scheduleType = null;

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
     * Data em que o pedido foi confirmado pelo gestor
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?\DateTimeInterface $confirmedAt = null;

    /**
     * Data em que o cliente recebeu o produto (Entrega ou Retirada concluída)
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    protected ?\DateTimeInterface $completedAt = null;
    
    /**
     * Campo para armazenar observações adicionais feitas pelo cliente no checkout.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $notes = null;

    public function __construct()
    {
        $this->initializeOrderAdjustments();
        $this->initializeOrderLogs();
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

    public function getPaymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?PaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;
        return $this;
    }

    public function getScheduleType(): ?ScheduleType { return $this->scheduleType; }
    public function setScheduleType(?ScheduleType $type): self { $this->scheduleType = $type; return $this; }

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

    public function getConfirmedAt(): ?\DateTimeInterface
    {
        return $this->confirmedAt;
    }

    public function setConfirmedAt(?\DateTimeInterface $confirmedAt): self
    {
        $this->confirmedAt = $confirmedAt;

        return $this;
    }

    public function getCompletedAt(): ?\DateTimeInterface
    {
        return $this->completedAt;
    }

    public function setCompletedAt(?\DateTimeInterface $completedAt): self
    {
        $this->completedAt = $completedAt;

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
