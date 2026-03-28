<?php

namespace App\Bundles\Core\Dto\Order;

class DayOption
{
    public function __construct(
        private readonly string $date,
        private readonly string $dayName,
        private readonly string $dayNumber,
        private readonly string $fullDate,
        private readonly array $deliveryHours = [], // Horas filtradas para Entrega
        private readonly array $pickupHours = [],    // Horas filtradas para Retirada
        private array $onlinePayments = [], // Para pagamentos via Stripe/MercadoPago
        private array $localPayments = []    // Para pagamentos na Entrega/Retirada (Cash, POS)
    ) {}

    public function getDate(): string { return $this->date; }
    public function getDayName(): string { return $this->dayName; }
    public function getDayNumber(): string { return $this->dayNumber; }
    public function getFullDate(): string { return $this->fullDate; }
    public function getDeliveryHours(): array { return $this->deliveryHours; }
    public function getPickupHours(): array { return $this->pickupHours; }

    public function setOnlinePayments(array $methods): void { $this->onlinePayments = $methods; }
    public function getOnlinePayments(): array { return $this->onlinePayments; }

    public function setLocalPayments(array $methods): void { $this->localPayments = $methods; }
    public function getLocalPayments(): array { return $this->localPayments; }
}
