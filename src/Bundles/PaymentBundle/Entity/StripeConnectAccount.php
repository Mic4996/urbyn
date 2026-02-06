<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountStatusInterface;
use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\Abstracts\AbstractConnectedAccount;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StripeConnectAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__stripe_connect_account')]
class StripeConnectAccount extends AbstractConnectedAccount implements ConnectedAccountStatusInterface
{
    // Tipo de negócio ('individual', 'company', etc.). Nulo até o onboarding.
    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $businessType = null;

    // Se o onboarding básico foi concluído.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $detailsSubmitted = null;

    // Se a conta pode processar cobranças.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $chargesEnabled = null;

    // Se a conta pode receber repasses/saques.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $payoutsEnabled = null;

    public function __construct(WorkspaceProfile $profile, string $accountId, string $email, string $country = 'BR')
    {
        $this->profile = $profile;
        $this->accountId = $accountId;
        $this->email = $email;
        $this->country = $country;
        $this->createdAt = new \DateTimeImmutable();
        $this->gateway = Gateway::STRIPE;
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

    /**
     * Verifica se a conta está totalmente operacional (detalhes enviados, cobranças e repasses habilitados).
     */
    public function isFullyEnabled(): bool
    {
        return $this->status === ConnectedAccountStatus::ENABLED && $this->detailsSubmitted && $this->chargesEnabled && $this->payoutsEnabled 
        && ($this->allowCreditCard || $this->allowTicket || $this->allowPix);
    }

    // ---- Interface ConnectedAccountStatusInterface ----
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
    // end ---- Interface ConnectedAccountStatusInterface ----

    // --- Interface ConnectedAccountStatusInterface ---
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
    // end --- Interface ConnectedAccountStatusInterface ---
}
