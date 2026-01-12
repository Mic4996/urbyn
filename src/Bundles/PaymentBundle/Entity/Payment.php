<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payment_bundle__payments')]
class Payment
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    /**
     * ID do pagamento no gateway (Stripe, Mercado Pago, etc.)
     */
    #[ORM\Column(type: Types::STRING, length: 180, nullable: true)]
    private ?string $gatewayPaymentId = null;

    /**
     * Nome do gateway (ex: stripe, mercadopago)
     */
    #[ORM\Column(type: Types::STRING, length: 60)]
    private string $gatewayName;

    /**
     * Status do pagamento.
     */
    #[ORM\Column(enumType: PaymentStatus::class)]
    private PaymentStatus $status = PaymentStatus::PENDING;

    // tipo de contexto do pagamento
    #[ORM\Column(enumType: PaymentContextType::class)]
    private PaymentContextType $contextType;

    /**
     * Valor total do pagamento.
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    private float $amount = 0.0;

    // Moeda
    #[ORM\Column(type: Types::STRING, length: 3, options: ['default' => 'brl'])]
    private string $currency = 'brl';

    /**
     * Breve descrição do pagamento (ex: "Assinatura do plano PRO", "Pedido #1234").
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $description = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $checkoutUrl = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $expiresAt = null;

    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTimeInterface $paidAt = null;

    /**
     * O lado inverso da relação. 
     * Muitos pagamentos podem pertencer a um único pedido (AbstractOrder).
     */
    #[ORM\ManyToOne(targetEntity: AbstractOrder::class, inversedBy: 'payments')]
    #[ORM\JoinColumn(name: 'order_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?AbstractOrder $order = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGatewayPaymentId(): ?string
    {
        return $this->gatewayPaymentId;
    }

    public function setGatewayPaymentId(string $gatewayPaymentId): self
    {
        $this->gatewayPaymentId = $gatewayPaymentId;
        return $this;
    }

    public function getGatewayName(): string
    {
        return $this->gatewayName;
    }

    public function setGatewayName(string $gatewayName): self
    {
        $this->gatewayName = $gatewayName;
        return $this;
    }

    public function getStatus(): PaymentStatus
    {
        return $this->status;
    }

    public function setStatus(PaymentStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getContextType(): PaymentContextType
    {
        return $this->contextType;
    }

    public function setContextType(PaymentContextType $contextType): self
    {
        $this->contextType = $contextType;
        return $this;
    }

    public function getAmount(): float
    {
        return $this->amount;
    }

    public function setAmount(float $amount): self
    {
        $this->amount = $amount;
        return $this;
    }

    public function getCurrency(): string
    {
        return $this->currency;
    }

    public function setCurrency(string $currency): self
    {
        $this->currency = $currency;
        return $this;
    }

    public function getDescription(): ?string
    {
        return $this->description;
    }

    public function setDescription(?string $description): self
    {
        $this->description = $description;
        return $this;
    }

    public function getCheckoutUrl(): ?string
    {
        return $this->checkoutUrl;
    }

    public function setCheckoutUrl(?string $checkoutUrl): self
    {
        $this->checkoutUrl = $checkoutUrl;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeInterface
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeInterface $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getPaidAt(): ?\DateTimeInterface
    {
        return $this->paidAt;
    }

    public function setPaidAt(?\DateTimeInterface $paidAt): self
    {
        $this->paidAt = $paidAt;
        return $this;
    }

    public function getOrder(): ?AbstractOrder
    {
        return $this->order;
    }

    public function setOrder(?AbstractOrder $order): self
    {
        $this->order = $order;
        return $this;
    }

    public function isPaid(): bool
    {
        return $this->status === PaymentStatus::PAID;
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::PENDING;
    }

    public function isFailed(): bool
    {
        return $this->status === PaymentStatus::FAILED;
    }

    public function isActive(): bool
    {
        return $this->isPending() && $this->getExpiresAt() && $this->getExpiresAt() > new \DateTimeImmutable();
    }

}
