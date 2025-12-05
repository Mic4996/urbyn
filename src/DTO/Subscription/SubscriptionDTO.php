<?php

namespace App\DTO\Subscription;

use App\Entity\Price;
use App\Entity\Product;
use App\Entity\User;
use App\Entity\UserSubscription;
use App\Enum\ProductType;
use Doctrine\Common\Collections\Collection;

/** 
 * @deprecated Esta classe está obsoleta e será removida em futuras versões. 
 */
class SubscriptionDTO
{
    public function __construct(
        private readonly UserSubscription $subscription
    ) {}

    public function getName(): string
    {
        return $this->getProduct()->getName();
    }

    public function getPrice(bool $formatted = false): string|float
    {
        $amount = $this->getPriceEntity()->getUnitAmount() / 100;

        return $formatted
            ? 'R$ ' . number_format($amount, 2, ',', '.')
            : $amount;
    }

    public function isActive(): bool
    {
        return $this->subscription->isActive();
    }

    public function getCurrentPeriodEnd(bool $formatted = false): string|int
    {
        return $this->formatDate($this->subscription->getCurrentPeriodEnd(), $formatted);
    }

    public function getCurrentPeriodStart(bool $formatted = false): string|int
    {
        return $this->formatDate($this->subscription->getCurrentPeriodStart(), $formatted);
    }

    public function getProductType(): ProductType
    {
        return $this->getProduct()->getProductType();
    }

    public function getProfileTypeName(): string
    {
        return $this->getProduct()->getProductType()->getName();
    }

    public function getFeatures(): Collection
    {
        return $this->getProduct()->getProductFeatures();
    }

    // Helpers
    public function getUser(): User 
    {
        return $this->subscription->getUser();
    }

    public function getProduct(): Product
    {
        return $this->subscription->getProduct();
    }

    private function getPriceEntity(): Price
    {
        return $this->getProduct()->getPrice();
    }

    private function formatDate(?\DateTimeInterface $date, bool $formatted): string|int
    {
        if ($date === null) {
            return 'N/A';
        }

        return $formatted
            ? $this->formatBrazilianDate($date)
            : $date->getTimestamp();
    }

    private function formatBrazilianDate(?\DateTimeInterface $date): string
    {
        if (!$date) {
            return '';
        }

        // Defina o locale para português do Brasil
        $formatter = new \IntlDateFormatter(
            'pt_BR',
            \IntlDateFormatter::LONG,
            \IntlDateFormatter::NONE,
            $date->getTimezone()->getName(),
            \IntlDateFormatter::GREGORIAN,
            "d 'de' MMMM 'de' y"
        );

        return $formatter->format($date);
    }
}
