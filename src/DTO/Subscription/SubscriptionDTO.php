<?php

namespace App\DTO\Subscription;

use App\Entity\Price;
use App\Entity\Product;
use App\Entity\ProductFeature;
use App\Entity\User;
use App\Entity\UserSubscription;
use App\Enum\FeatureLookupKey;
use App\Enum\ProductProfileType;
use App\Service\Subscription\SubscriptionFeatureChecker;
use Doctrine\Common\Collections\Collection;

class SubscriptionDTO
{
    public function __construct(
        private readonly UserSubscription $subscription,
        private readonly SubscriptionFeatureChecker $featureChecker,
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

    public function getProfileType(): ProductProfileType
    {
        return $this->getProduct()->getProductProfileType();
    }

    public function getProfileTypeName(): string
    {
        return $this->getProduct()->getProductProfileType()->getName();
    }

    public function getFeatures(): Collection
    {
        return $this->getProduct()->getProductFeatures();
    }

    /**
     * Verifica se a assinatura possui uma funcionalidade específica.
     *
     * @param FeatureLookupKey|string $featureLookupKey A funcionalidade a ser verificada.
     * @return bool Retorna true se a funcionalidade estiver presente, caso contrário, false.
     */
    public function hasFeature(FeatureLookupKey|string $featureLookupKey): bool
    {
        return $this->featureChecker->hasFeature($this->subscription, $featureLookupKey);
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
