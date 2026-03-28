<?php

namespace App\Bundles\Core\Dto\Order;

use App\Bundles\Core\Enum\Order\ScheduleType;

class ScheduleOption
{
    public function __construct(
        private readonly ScheduleType $type,
        private readonly string $label,
        private readonly string $description,
        private readonly string $icon = 'lucide:calendar-range',
        private readonly ?string $timeDelivery = null,
        private readonly ?string $timePickup = null,
        private array $onlinePayments = [],
        private array $localPayments = []
    ) {}

    public function getType(): ScheduleType { return $this->type; }
    public function getLabel(): string { return $this->label; }
    public function getDescription(): string { return $this->description; }
    public function getIcon(): string { return $this->icon; }
    public function getTimeDelivery(): ?string { return $this->timeDelivery; }
    public function getTimePickup(): ?string { return $this->timePickup; }

    public function setOnlinePayments(array $methods): void { $this->onlinePayments = $methods; }
    public function getOnlinePayments(): array { return $this->onlinePayments; }

    public function setLocalPayments(array $methods): void { $this->localPayments = $methods; }
    public function getLocalPayments(): array { return $this->localPayments; }
}