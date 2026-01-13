<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountStatusInterface;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Repository\MercadoPagoConnectAccountRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MercadoPagoConnectAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__mercadopago_connect_account')]
class MercadoPagoConnectAccount implements ConnectedAccountInterface, ConnectedAccountStatusInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'mercadoPagoConnectAccount', targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    // ID do usuário do Mercado Pago (retornado no OAuth)
    #[ORM\Column(type: Types::STRING, length: 64, unique: true)]
    private string $accountId;

    #[ORM\Column(type: Types::STRING, enumType: ConnectedAccountStatus::class, length: 20, options: ['default' => 'pending'])]
    private ConnectedAccountStatus $status = ConnectedAccountStatus::PENDING;

    // E-mail da conta Mercado Pago
    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $email;

    // País da conta (geralmente 'BR')
    #[ORM\Column(type: Types::STRING, length: 2, nullable: false)]
    private string $country = 'BR';

    // Tokens de autenticação OAuth
    #[ORM\Column(type: Types::STRING, length: 512)]
    private string $accessToken;

    #[ORM\Column(type: Types::STRING, length: 512, nullable: true)]
    private ?string $refreshToken = null;

    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $publicKey = null;

    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $liveMode = null;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowPix = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowCreditCard = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $allowTicket = false;

    // Expiração do access token (timestamp do OAuth)
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    // Data de criação
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    private bool $isDefault = false;

    public function __construct(WorkspaceProfile $profile, string $accountId, string $email, string $accessToken)
    {
        $this->profile = $profile;
        $this->accountId = $accountId;
        $this->email = $email;
        $this->accessToken = $accessToken;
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

    public function getStatus(): ConnectedAccountStatus
    {
        if (empty($this->accessToken)) {
            return ConnectedAccountStatus::PENDING;
        }

        if ($this->isExpired()) {
            return ConnectedAccountStatus::DISABLED;
        }

        return $this->status;
    }

    public function setStatus(ConnectedAccountStatus $status): self
    {
        $this->status = $status;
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

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;
        return $this;
    }

    public function getPublicKey(): ?string
    {
        return $this->publicKey;
    }

    public function setPublicKey(?string $publicKey): self
    {
        $this->publicKey = $publicKey;
        return $this;
    }

    public function getLiveMode(): ?string
    {
        return $this->liveMode;
    }

    public function setLiveMode(?string $liveMode): self
    {
        $this->liveMode = $liveMode;
        return $this;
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
    
    public function getAccessToken(): string
    {
        return $this->accessToken;
    }

    public function setAccessToken(string $accessToken): self
    {
        $this->accessToken = $accessToken;
        return $this;
    }

    public function getRefreshToken(): ?string
    {
        return $this->refreshToken;
    }

    public function setRefreshToken(?string $refreshToken): self
    {
        $this->refreshToken = $refreshToken;
        return $this;
    }

    public function getExpiresAt(): ?\DateTimeImmutable
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?\DateTimeImmutable $expiresAt): self
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function isFullyEnabled(): bool
    {
        return !empty($this->accessToken) && $this->expiresAt?->getTimestamp() > time() 
            && ($this->allowPix || $this->allowCreditCard || $this->allowTicket);
    }

    // ---- Interface de status ----
    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < new \DateTimeImmutable();
    }

    public function isAuthorized(): bool
    {
        return !empty($this->accessToken);
    }

    public function isConnected(): bool
    {
        return $this->getStatus()->isConnected();
    }

    public function isPending(): bool
    {
        return $this->getStatus()->isPending();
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
            gateway: Gateway::MERCADOPAGO->value,
            status: $this->getStatus(),
            accountId: $this->accountId,
            displayName: Gateway::MERCADOPAGO->getLabel(),
            lastSyncAt: $this->createdAt,
            metadata: [
                'email' => $this->email,
                'country' => $this->country,
                'live_mode' => $this->liveMode,
                'expires_at' => $this->expiresAt?->format(DATE_ATOM),
            ]
        );
    }
}
