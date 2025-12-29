<?php

namespace App\Entity\Abstracts;

use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PluginsBundle\Entity\Booking\BookingOrder;
use App\Bundles\Workspace\Entity\Address;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Enum\OrderStatus;
use App\Contracts\CustomerDataInterface;
use App\Contracts\OrderInterface;
use App\Entity\OrderChangeLog;
use App\Entity\User;
use App\Enum\DeliveryType;
use App\Enum\PaymentMethod;
use App\Repository\AbstractOrderRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Gedmo\Tool\ClassUtils;

#[ORM\Entity(repositoryClass: AbstractOrderRepository::class)]
#[ORM\Table(name: 'orders')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'order_type', type: 'string')]
#[ORM\DiscriminatorMap([
    'booking' => BookingOrder::class,
])]
abstract class AbstractOrder implements OrderInterface, CustomerDataInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\Column(name: 'order_status', length: 50, enumType: OrderStatus::class, options: [
        "default" => OrderStatus::DRAFT
    ])]
    protected OrderStatus $status = OrderStatus::DRAFT;

    #[ORM\ManyToOne(inversedBy: 'orders')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?User $user = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?WorkspaceProfile $seller = null;

    #[ORM\Column(type: 'string', length: 180)]
    protected string $sellerName;

    #[ORM\Column(type: 'string', length: 180, nullable: true)]
    protected ?string $customerName = null;

    #[ORM\Column(type: 'string', length: 20, nullable: true)]
    protected ?string $customerPhone = null;

    #[ORM\Column(type: 'string', length: 180, nullable: true)]
    protected ?string $customerEmail = null;

    /**
     * O tipo de logística escolhido (Entrega ou Retirada), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 30, enumType: DeliveryType::class, nullable: true)]
    protected ?DeliveryType $deliveryType = null;

    /**
     * O método de pagamento escolhido pelo cliente (Pix Manual, Na Entrega, etc.), usando o Enum.
     */
    #[ORM\Column(type: 'string', length: 50, enumType: PaymentMethod::class, nullable: true)]
    protected ?PaymentMethod $paymentMethod = null;

    /**
     * O gatway de pagamento online escolhido para este pedido (Stripe, Mercado Pago, etc.)
     */
    #[ORM\Column(type: 'string', length: 50, enumType: Gateway::class, nullable: true)]
    protected ?Gateway $gateway = null;

    /**
     * O endereço de entrega que foi definido no momento da finalização do pedido.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $deliveryAddressText = null;

    /**
     * O endereço de retirada que o usuarios selecionou no checkout.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $pickupAddressText = null;

    /**
     * Data/Hora prevista para entrega ou retirada do pedido.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $scheduledAt = null;
    
    /**
     * Campo para armazenar observações adicionais feitas pelo cliente no checkout.
     */
    #[ORM\Column(type: 'text', nullable: true)]
    protected ?string $notes = null;

    #[ORM\Column(type: Types::DECIMAL, name: 'delivery_type_fee', precision: 8, scale: 2, options: ["default" => '0.00'])]
    protected string $deliveryTypeFee = '0.00';

    #[ORM\Column(type: Types::DECIMAL, name: 'subtotal', precision: 8, scale: 2, options: ["default" => '0.00'])]
    protected string $subtotal = '0.00';

    #[ORM\Column(type: Types::DECIMAL, name: 'total', precision: 8, scale: 2, options: ["default" => '0.00'])]
    protected string $total = '0.00';

    #[ORM\Column(type: 'integer', options: ['default' => 0])]
    protected int $itemsCount = 0;

    #[ORM\Column(type: 'string', length: 36, nullable: true, unique: true)]
    protected ?string $guestIdentifier = null;

    /**
     * Pagamento associado ao pedido (Stripe, Mercado Pago, etc.)
     */
    #[ORM\OneToOne(targetEntity: Payment::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(name: 'payment_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    protected ?Payment $payment = null;

    #[ORM\OneToMany(mappedBy: 'order', targetEntity: OrderChangeLog::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['changedAt' => 'DESC'])]
    private Collection $changeLogs;

    public function __construct()
    {
        $this->changeLogs = new ArrayCollection();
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

    public function getPaymentMethod(): ?PaymentMethod
    {
        return $this->paymentMethod;
    }

    public function setPaymentMethod(?PaymentMethod $paymentMethod): self
    {
        $this->paymentMethod = $paymentMethod;

        return $this;
    }

    public function getGateway(): ?Gateway
    {
        return $this->gateway;
    }

    public function setGateway(?Gateway $gateway): self
    {
        $this->gateway = $gateway;
        return $this;
    }

    public function setDeliveryAddressText(?string $address): self
    {
        $this->deliveryAddressText = $address;
        return $this;
    }

    public function getDeliveryAddressText(): ?string
    {
        return $this->deliveryAddressText;
    }

    public function getPickupAddressText(): ?string
    {
        return $this->pickupAddressText;
    }

    public function setPickupAddressText(string|Address|null $pickupAddress): static
    {
        $addressText = null;
        if($pickupAddress instanceof Address) {
            $addressText = sprintf(
                '%s — %s',
                $pickupAddress->getName(),
                $pickupAddress->getFormattedAddress()
            );
        }elseif(is_string($pickupAddress)) {
            $addressText = $pickupAddress;
        }

        $this->pickupAddressText = $addressText;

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

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): self
    {
        $this->notes = $notes;

        return $this;
    }

    public function getCustomerName(): ?string
    {
        return $this->customerName;
    }

    public function setCustomerName(string $customerName): self
    {
        if ($this->status !== OrderStatus::DRAFT && isset($this->customerName)) {
            throw new \LogicException('O nome do cliente não pode ser alterado após a finalização do pedido.');
        }

        $this->customerName = $customerName;
        return $this;
    }

    public function getCustomerPhone(): ?string
    {
        return $this->customerPhone;
    }

    public function setCustomerPhone(string $customerPhone): self
    {
        if ($this->status !== OrderStatus::DRAFT && isset($this->customerPhone)){
            throw new \LogicException('O telefone do cliente não pode ser alterado após a finalização do pedido.');
        }

        $this->customerPhone = $customerPhone;
        return $this;
    }

    public function getCustomerEmail(): ?string
    {
        return $this->customerEmail;
    }

    public function setCustomerEmail(string $customerEmail): self
    {
        if ($this->status !== OrderStatus::DRAFT && isset($this->customerEmail)) {
            throw new \LogicException('O e-mail do cliente não pode ser alterado após a finalização do pedido.');
        }

        $this->customerEmail = $customerEmail;
        return $this;
    }

    public function getSubtotal(): float
    {
        return (float)$this->subtotal;
    
    }

    public function setSubtotal(string $subtotal): static
    {
        $this->subtotal = $subtotal;
        return $this;
    }

    public function getTotal(): float
    {
        return (float)$this->total;
    }

    public function setTotal(string $total): static
    {
        $this->total = $total;
        return $this;
    }

    public function getItemsCount(): int
    {
        return $this->itemsCount;
    }

    public function setItemsCount(int $itemsCount): static
    {
        $this->itemsCount = $itemsCount;
        return $this;
    }

    public function getDeliveryTypeFee(): float
    {
        return (float)$this->deliveryTypeFee;
    }

    public function setDeliveryTypeFee(string $deliveryTypeFee): static
    {
        $this->deliveryTypeFee = $deliveryTypeFee;
        return $this;
    }

    public function getGuestIdentifier(): ?string
    {
        return $this->guestIdentifier;
    }

    public function setGuestIdentifier(?string $guestIdentifier): self
    {
        $this->guestIdentifier = $guestIdentifier;
        return $this;
    }

    /**
     * Verifica se o pedido foi feito por um visitante (guest) ou por um usuário autenticado.
     *
     * @return bool
     */
    public function isGuest(): bool
    {
        return $this->user === null && $this->guestIdentifier !== null;
    }

    public function getPayment(): ?Payment
    {
        return $this->payment;
    }

    public function setPayment(?Payment $payment): self
    {
        $this->payment = $payment;
        return $this;
    }

    /**
     * @return Collection<int, OrderChangeLog>
     */
    public function getChangeLogs(): Collection
    {
        return $this->changeLogs;
    }

    public function addChangeLog(OrderChangeLog $changeLog): static
    {
        if (!$this->changeLogs->contains($changeLog)) {
            $this->changeLogs->add($changeLog);
            $changeLog->setOrder($this);
        }

        return $this;
    }

    /**
     * Retorna o tipo do plugin baseado no DiscriminatorMap do Doctrine.
     * Isso evita que você tenha que digitar manualmente 'booking' ou 'shop'.
     */
    public function getPluginType(): string
    {
        // Obtém o nome da classe real (lida com proxies do Doctrine)
        $className = ClassUtils::getClass($this);
        
        // Se você quiser algo mais performático e direto:
        if ($this instanceof BookingOrder) {
            return 'booking';
        }

        // Caso tenha muitos plugins e queira algo totalmente dinâmico via Reflection:
        return strtolower((new \ReflectionClass($className))->getShortName());
    }
}
