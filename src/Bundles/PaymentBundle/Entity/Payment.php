<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Entity\Abstracts\AbstractConnectedAccount;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Entity\Abstracts\AbstractOrder;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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
     * ID da Sessão ou Checkout (Ex: Stripe cs_..., MP Preference ID)
     * Útil para identificar de onde o usuário veio.
     */
    #[ORM\Column(type: Types::STRING, length: 180, nullable: true)]
    private ?string $gatewaySessionId = null;

    /**
     * ID Real do Pagamento/Transação (Ex: Stripe pi_..., MP Payment ID)
     * É este ID que usamos para conciliação, estornos e taxas.
     */
    #[ORM\Column(type: Types::STRING, length: 180, nullable: true)]
    private ?string $gatewayTransactionId = null;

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

    /**
     * Lucro da plataforma (Sua comissão fixa/percentual).
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, options: ['default' => '0.00'])]
    private float $platformFee = 0.0;

    /**
     * Custo de processamento do Gateway (O que o Stripe/MP cobrou de custo técnico).
     */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2, options: ['default' => '0.00'])]
    private float $gatewayFee = 0.0;

    /**
     * Indica se este pagamento requer a coleta de taxas de processamento (Stripe Reversal).
     */
    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $requiresFeeCollection = false;

    /**
     * Status da coleta (ex: 'pending', 'collected', 'failed', 'not_applicable').
     */
    #[ORM\Column(type: Types::STRING, length: 20, enumType: PaymentFeeCollectionStatus::class, options: ['default' => 'not_applicable'])]
    private PaymentFeeCollectionStatus $feeCollectionStatus = PaymentFeeCollectionStatus::NOT_APPLICABLE;

    /**
     * Descrição detalhada do custo (ex: "Taxa Cartão (3.99% + 0.39)").
     */
    #[ORM\Column(type: Types::STRING, length: 255, nullable: true)]
    private ?string $gatewayFeeDescription = null;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: PaymentMethodType::class, options: ['default' => 'unknown'])]
    private PaymentMethodType $methodType = PaymentMethodType::UNKNOWN;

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

    /**
     * Conta conectada usada para processar este pagamento (se aplicável).
     * Pode ser nulo se o pagamento não usar uma conta conectada.
     * Muitos pagamentos podem estar associados a uma única conta conectada.
     */
    #[ORM\ManyToOne(targetEntity: AbstractConnectedAccount::class, inversedBy: 'payments')]
    #[ORM\JoinColumn(name: 'connected_account_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?AbstractConnectedAccount $connectedAccount = null;

    /**
     * @var Collection<int, PaymentRefund>
     */
    #[ORM\OneToMany(mappedBy: 'payment', targetEntity: PaymentRefund::class, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])] // O mais novo sempre primeiro
    private Collection $refunds;

    public function __construct()
    {
        $this->refunds = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getGatewaySessionId(): ?string
    {
        return $this->gatewaySessionId;
    }

    public function setGatewaySessionId(?string $gatewaySessionId): self
    {
        $this->gatewaySessionId = $gatewaySessionId;
        return $this;
    }

    public function getGatewayTransactionId(): ?string
    {
        return $this->gatewayTransactionId;
    }

    public function setGatewayTransactionId(?string $gatewayTransactionId): self
    {
        $this->gatewayTransactionId = $gatewayTransactionId;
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

    public function getPlatformFee(): float { return $this->platformFee; }
    public function setPlatformFee(float $platformFee): self { $this->platformFee = $platformFee; return $this; }

    public function getGatewayFee(): float { return $this->gatewayFee; }
    public function setGatewayFee(float $gatewayFee): self { $this->gatewayFee = $gatewayFee; return $this; }

    /**
     * Calcula o valor líquido final
     */
    public function getNetAmount(): float
    {
        // Arredondamos para 2 casas decimais para garantir precisão monetária
        return round($this->amount - ($this->platformFee + $this->gatewayFee), 2);
    }

    public function requiresFeeCollection(): bool { return $this->requiresFeeCollection; }
    public function setRequiresFeeCollection(bool $val): self { $this->requiresFeeCollection = $val; return $this; }

    public function getFeeCollectionStatus(): PaymentFeeCollectionStatus { return $this->feeCollectionStatus; }
    public function setFeeCollectionStatus(PaymentFeeCollectionStatus $status): self 
    { 
        $this->feeCollectionStatus = $status; 
        return $this; 
    }
    public function getGatewayFeeDescription(): ?string { return $this->gatewayFeeDescription; }
    public function setGatewayFeeDescription(?string $desc): self { $this->gatewayFeeDescription = $desc; return $this; }

    public function getMethodType(): PaymentMethodType { return $this->methodType; }
    public function setMethodType(PaymentMethodType $methodType): self 
    { 
        $this->methodType = $methodType; 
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

    public function getConnectedAccount(): ?AbstractConnectedAccount
    {
        return $this->connectedAccount;
    }

    public function setConnectedAccount(?AbstractConnectedAccount $connectedAccount): self
    {
        $this->connectedAccount = $connectedAccount;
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

    /**
     * Verifica se o pagamento está expirado (considerando a data de expiração, se houver).
     * esse dado e salvo no momento da criação do pagamento e deve ter a mesma definição do gateway.
     */
    public function isExpired(): bool {
        return $this->getExpiresAt() && $this->getExpiresAt() < new \DateTimeImmutable();
    }

    public function isActive(): bool
    {
        // Se o status for final (PAID, FAILED, EXPIRED, etc), nunca está ativo.
        if ($this->status->isFinal()) {
            return false;
        }

        // Se tiver data de expiração e já passou, não está mais ativo.
        if ($this->getExpiresAt() && $this->getExpiresAt() < new \DateTimeImmutable()) {
            return false;
        }

        // Status como PENDING, PROCESSING e REQUIRES_ACTION são considerados ativos
        return in_array($this->status, [
            PaymentStatus::PENDING,
            PaymentStatus::PROCESSING,
            PaymentStatus::REQUIRES_ACTION
        ], true);
    }

    /**
     * @return Collection<int, PaymentRefund>
     */
    public function getRefunds(): Collection
    {
        return $this->refunds;
    }

    /**
     * Pega o último processo de reembolso iniciado.
     */
    public function getLatestRefund(): ?PaymentRefund
    {
        return $this->refunds->first() ?: null;
    }

    public function addRefund(PaymentRefund $refund): self
    {
        if (!$this->refunds->contains($refund)) {
            $this->refunds->add($refund);
        }

        return $this;
    }
}
