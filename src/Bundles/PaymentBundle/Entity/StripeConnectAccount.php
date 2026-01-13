<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountStatusInterface;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StripeConnectAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__stripe_connect_account')]
class StripeConnectAccount implements ConnectedAccountInterface, ConnectedAccountStatusInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    // Relacionamento com o perfil de trabalho (comercial, afiliado, etc)
    #[ORM\OneToOne(inversedBy: 'stripeConnectAccount', targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    // ID da Conta Stripe (ex: acct_1Q1abc2DEFghi). Não pode ser nulo e é único.
    #[ORM\Column(type: Types::STRING, length: 64, unique: true, nullable: false)]
    private string $accountId;

    #[ORM\Column(type: Types::STRING, enumType: ConnectedAccountStatus::class, length: 20, options: ['default' => 'pending'])]
    private ConnectedAccountStatus $status = ConnectedAccountStatus::PENDING;

    // Código do País (ex: BR, US). Não pode ser nulo e é de 2 caracteres.
    #[ORM\Column(type: Types::STRING, length: 2, nullable: false)]
    private string $country;

    // E-mail da Conta Stripe.
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $email;

    // Tipo de negócio ('individual', 'company', etc.). Nulo até o onboarding.
    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $businessType = null;

    // Data de criação do registro no Urbyn.
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    // Se o onboarding básico foi concluído.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $detailsSubmitted = null;

    // Se a conta pode processar cobranças.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $chargesEnabled = null;

    // Se a conta pode receber repasses/saques.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $payoutsEnabled = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowPix = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowCreditCard = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowTicket = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isDefault = false;

    public function __construct(WorkspaceProfile $profile, string $accountId, string $email, string $country = 'BR')
    {
        $this->profile = $profile;
        $this->accountId = $accountId;
        $this->email = $email;
        $this->country = $country;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProfile(): WorkspaceProfile
    {
        return $this->profile;
    }

    public function setProfile(WorkspaceProfile $profile): self
    {
        $this->profile = $profile;
        return $this;
    }

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function setAccountId(string $accountId): self
    {
        $this->accountId = $accountId;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function getBusinessType(): ?string
    {
        return $this->businessType;
    }

    public function setBusinessType(?string $businessType): self
    {
        $this->businessType = $businessType;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isDetailsSubmitted(): ?bool
    {
        return $this->detailsSubmitted;
    }

    public function setDetailsSubmitted(?bool $detailsSubmitted): self
    {
        $this->detailsSubmitted = $detailsSubmitted;

        return $this;
    }

    public function isChargesEnabled(): ?bool
    {
        return $this->chargesEnabled;
    }

    public function setChargesEnabled(?bool $chargesEnabled): self
    {
        $this->chargesEnabled = $chargesEnabled;

        return $this;
    }

    public function isPayoutsEnabled(): ?bool
    {
        return $this->payoutsEnabled;
    }

    public function setPayoutsEnabled(?bool $payoutsEnabled): self
    {
        $this->payoutsEnabled = $payoutsEnabled;

        return $this;
    }

    public function setStatus(ConnectedAccountStatus $status): self
    {
        $this->status = $status;

        return $this;
    }

    /**
     * Verifica se a conta está totalmente operacional (detalhes enviados, cobranças e repasses habilitados).
     */
    public function isFullyEnabled(): bool
    {
        return $this->detailsSubmitted && $this->chargesEnabled && $this->payoutsEnabled 
        && ($this->allowCreditCard || $this->allowTicket || $this->allowPix);
    }

    // ---- Interface de status ----
    public function getStatus(): ConnectedAccountStatus
    {
        if (!$this->detailsSubmitted) {
            return ConnectedAccountStatus::PENDING;
        }

        if (!$this->chargesEnabled || !$this->payoutsEnabled) {
            return ConnectedAccountStatus::DISABLED;
        }

        return $this->status;
    }

    public function isAllowPix(): bool
    {
        return $this->allowPix;
    }

    public function setAllowPix(bool $allowPix): self
    {
        $this->allowPix = $allowPix;
        return $this;
    }

    public function isAllowCreditCard(): bool
    {
        return $this->allowCreditCard;
    }

    public function setAllowCreditCard(bool $allowCreditCard): self
    {
        $this->allowCreditCard = $allowCreditCard;
        return $this;
    }

    public function isAllowTicket(): bool
    {
        return $this->allowTicket;
    }

    public function setAllowTicket(bool $allowTicket): self
    {
        $this->allowTicket = $allowTicket;
        return $this;
    }

    public function isConnected(): bool
    {
        return $this->getStatus()->isConnected();
    }

    public function isPending(): bool
    {
        return $this->getStatus()->isPending();
    }

    public function isRequiresPin(): bool
    {
        return $this->getStatus()->isRequiresPin();
    }

    public function isDisabled(): bool
    {
        return $this->getStatus()->isDisabled();
    }

    public function isNotConnected(): bool
    {
        return $this->getStatus()->isNotConnected();
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        return $this;
    }

    public function toDTO(): ConnectedAccountDTO
    {
        return new ConnectedAccountDTO(
            accountInterface: $this,
            gateway: Gateway::STRIPE->value,
            status: $this->getStatus(),
            accountId: $this->accountId,
            displayName: Gateway::STRIPE->getLabel(),
            lastSyncAt: $this->createdAt,
            metadata: [
                'email' => $this->email,
                'country' => $this->country,
                'business_type' => $this->businessType,
                'charges_enabled' => $this->chargesEnabled,
                'payouts_enabled' => $this->payoutsEnabled,
                'details_submitted' => $this->detailsSubmitted,
            ]
        );
    }
}
