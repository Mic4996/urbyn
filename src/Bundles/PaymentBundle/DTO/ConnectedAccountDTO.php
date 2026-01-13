<?php

namespace App\Bundles\PaymentBundle\DTO;

use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;

class ConnectedAccountDTO
{

    public function __construct(
        private ?ConnectedAccountInterface $accountInterface = null,
        private string $gateway,
        private ConnectedAccountStatus $status = ConnectedAccountStatus::NOT_CONNECTED,
        private ?string $accountId = null,
        private ?string $displayName = null,
        private ?\DateTimeInterface $lastSyncAt = null,
        private ?array $metadata = [],
    ) {}

    public function getAccountInterface(): ?ConnectedAccountInterface
    {
        return $this->accountInterface;
    }

    public function getGateway(): string
    {
        return $this->gateway;
    }

    public function getStatus(): ConnectedAccountStatus
    {
        return $this->status;
    }

    public function getAccountId(): ?string
    {
        return $this->accountId;
    }

    public function getDisplayName(): ?string
    {
        return $this->displayName;
    }

    public function getLastSyncAt(): ?\DateTimeInterface
    {
        return $this->lastSyncAt;
    }

    public function getMetadata(): array
    {
        return $this->metadata ?? [];
    }

    public function isConnected(): bool
    {
        return $this->status->isConnected();
    }

    public function isPending(): bool
    {
        return $this->status->isPending();
    }

    public function isDisabled(): bool
    {
        return $this->status->isDisabled();
    }

    public function isRequiresPin(): bool
    {
        return $this->status->isRequiresPin();
    }

    public function isNotConnected(): bool
    {
        return $this->status->isNotConnected();
    }
}
