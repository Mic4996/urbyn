<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Entity\Abstracts\AbstractConnectedAccount;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentContextType;
use App\Bundles\PaymentBundle\Enum\PaymentFeeCollectionStatus;
use App\Bundles\PaymentBundle\Enum\PaymentMethodType;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;
use App\Bundles\PaymentBundle\Repository\PaymentRepository;
use App\Common\Traits\TimestampableTrait;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payment_bundle__payments')]
#[ORM\HasLifecycleCallbacks]
class Payment
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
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
     * Código "Copia e Cola" do Pix (EMV BR Code).
     * Usado para que o cliente possa colar no App do banco.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $pixQrCode = null;

    /**
     * Imagem do QR Code em Base64.
     * Pode ser injetado direto no <img src="data:image/png;base64,{{ payment.pixQrCodeBase64 }}">
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $pixQrCodeBase64 = null;

   /**
     * Linha digitável do boleto (barcode).
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $ticketBarcode = null;

    /**
     * URL direta para o PDF do boleto gerado pelo gateway.
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $ticketPdfUrl = null;

    // Criar coluna gateway_coupon_id (string, nullable) para armazenar o ID do cupom usado no gateway (ex: Stripe Coupon ID, MP Campaign ID)
    #[ORM\Column(type: Types::STRING, length: 180, nullable: true)]
    private ?string $gatewayCouponId = null;

    /**
     * Gateway (ex: stripe, mercadopago)
     */
    #[ORM\Column(enumType: Gateway::class)]
    private Gateway $gateway;

    /**
     * Status do pagamento.
     */
    #[ORM\Column(enumType: PaymentStatus::class)]
    private PaymentStatus $status = PaymentStatus::PENDING;

    // tipo de contexto do pagamento
    #[ORM\Column(enumType: PaymentContextType::class)]
    private PaymentContextType $contextType;

    #[ORM\Column(type: Types::STRING, length: 50)]
    private string $contextId;

    /**
     * Valor total do pagamento (em centavos).
     */
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $amount = 0;

    /**
     * Lucro da plataforma (em centavos).
     */
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $platformFee = 0;

    /**
     * Custo de processamento do Gateway (em centavos).
     */
    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $gatewayFee = 0;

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
     * Conta conectada usada para processar este pagamento (se aplicável).
     * Pode ser nulo se o pagamento não usar uma conta conectada.
     * Muitos pagamentos podem estar associados a uma única conta conectada.
     */
    #[ORM\ManyToOne(targetEntity: AbstractConnectedAccount::class, inversedBy: 'payments')]
    #[ORM\JoinColumn(name: 'connected_account_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?AbstractConnectedAccount $connectedAccount = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    private ?User $user = null;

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

    /**
     * Quando Stripe, este é o Payment Intent ID (pi_...). Para Mercado Pago e o ID do pagamento.
     */
    public function getGatewayTransactionId(): ?string
    {
        return $this->gatewayTransactionId;
    }

    public function setGatewayTransactionId(?string $gatewayTransactionId): self
    {
        $this->gatewayTransactionId = $gatewayTransactionId;
        return $this;
    }

    public function getPixQrCode(): ?string
    {
        return $this->pixQrCode;
    }

    public function setPixQrCode(?string $pixQrCode): self
    {
        $this->pixQrCode = $pixQrCode;
        return $this;
    }

    public function getPixQrCodeBase64(): ?string
    {
        return $this->pixQrCodeBase64;
    }

    public function setPixQrCodeBase64(?string $pixQrCodeBase64): self
    {
        $this->pixQrCodeBase64 = $pixQrCodeBase64;
        return $this;
    }

    public function getTicketBarcode(): ?string
    {
        return $this->ticketBarcode;
    }

    public function setTicketBarcode(?string $ticketBarcode): self
    {
        $this->ticketBarcode = $ticketBarcode;
        return $this;
    }

    public function getTicketPdfUrl(): ?string
    {
        return $this->ticketPdfUrl;
    }

    public function setTicketPdfUrl(?string $ticketPdfUrl): self
    {
        $this->ticketPdfUrl = $ticketPdfUrl;
        return $this;
    }

    public function getGatewayCouponId(): ?string
    {
        return $this->gatewayCouponId;
    }

    public function setGatewayCouponId(?string $gatewayCouponId): self
    {
        $this->gatewayCouponId = $gatewayCouponId;
        return $this;
    }
    
    public function getGateway(): Gateway
    {
        return $this->gateway;
    }

    public function setGateway(Gateway $gateway): self
    {
        $this->gateway = $gateway;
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

    public function getContextId(): string
    {
        return $this->contextId;
    }

    public function setContextId(string $contextId): self
    {
        $this->contextId = $contextId;
        return $this;
    }

    /**
     * @return int valor em centavos
     */
    public function getAmount(): int { return $this->amount; }

    /**
     * @param int $amount valor em centavos
     */
    public function setAmount(int $amount): self { $this->amount = $amount; return $this; }

    /**
     * @return int valor em centavos
     */
    public function getPlatformFee(): int { return $this->platformFee; }

    /**
     * @param int $platformFee valor em centavos
     */
    public function setPlatformFee(int $platformFee): self { $this->platformFee = $platformFee; return $this; }

    /**
     * @return int valor em centavos
     */
    public function getGatewayFee(): int { return $this->gatewayFee; }

    /**
     * @param int $gatewayFee valor em centavos
     */
    public function setGatewayFee(int $gatewayFee): self { $this->gatewayFee = $gatewayFee; return $this; }

    /**
     * Calcula o valor líquido final
     * @return int valor em centavos
     */
    public function getNetAmount(): int
    {
        return $this->amount - ($this->platformFee + $this->gatewayFee);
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

    public function getConnectedAccount(): ?AbstractConnectedAccount
    {
        return $this->connectedAccount;
    }

    public function setConnectedAccount(?AbstractConnectedAccount $connectedAccount): self
    {
        $this->connectedAccount = $connectedAccount;
        return $this;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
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

    public function isExpired(): bool 
    {
        if (!$this->expiresAt) {
            return false;
        }

        // Criamos o 'agora' e o 'vencimento' usando o mesmo referencial (UTC)
        // Isso ignora as configurações de php.ini de qualquer máquina
        $now = new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
        
        $expiration = \DateTimeImmutable::createFromInterface($this->expiresAt)
            ->setTimezone(new \DateTimeZone('UTC'));

        // Margem de segurança para evitar cancelamentos por milissegundos de delay
        $expirationWithGrace = $expiration->modify('+5 minutes');

        return $now > $expirationWithGrace;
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
