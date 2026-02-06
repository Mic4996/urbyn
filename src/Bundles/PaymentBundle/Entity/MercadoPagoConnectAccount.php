<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountStatusInterface;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Repository\MercadoPagoConnectAccountRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\Abstracts\AbstractConnectedAccount;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: MercadoPagoConnectAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__mercadopago_connect_account')]
class MercadoPagoConnectAccount extends AbstractConnectedAccount implements ConnectedAccountStatusInterface
{
    // Tokens de autenticação OAuth
    #[ORM\Column(type: Types::STRING, length: 512)]
    private string $accessToken;

    #[ORM\Column(type: Types::STRING, length: 512, nullable: true)]
    private ?string $refreshToken = null;

    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $publicKey = null;

    #[ORM\Column(type: Types::STRING, length: 128, nullable: true)]
    private ?string $liveMode = null;

    // Expiração do access token (timestamp do OAuth)
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $expiresAt = null;

    public function __construct(WorkspaceProfile $profile, string $accountId, string $email, string $accessToken)
    {
        $this->profile = $profile;
        $this->accountId = $accountId;
        $this->email = $email;
        $this->accessToken = $accessToken;
        $this->createdAt = new \DateTimeImmutable();
        $this->gateway = Gateway::MERCADOPAGO;
    }

    // --- Interface ConnectedAccountInterface ---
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
    // end --- Interface ConnectedAccountInterface ---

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
        return $this->status === ConnectedAccountStatus::ENABLED && !empty($this->accessToken) 
        && $this->expiresAt?->getTimestamp() > time() && ($this->allowPix || $this->allowCreditCard || $this->allowTicket);
    }

    public function isExpired(): bool
    {
        return $this->expiresAt !== null && $this->expiresAt < new \DateTimeImmutable();
    }

    // --- Interface ConnectedAccountStatusInterface ---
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
    // end --- Interface ConnectedAccountStatusInterface ---
}
