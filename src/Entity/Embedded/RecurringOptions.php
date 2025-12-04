<?php

namespace App\Entity\Embedded;

use App\Enum\RecurringIntervalType;
use App\Enum\UsageType;
use Doctrine\ORM\Mapping as ORM;

/**
 * @deprecated Use App\Bundles\PaymentBundle\Entity\Embedded\RecurringOptions instead
 */

#[ORM\Embeddable]
class RecurringOptions
{
    #[ORM\Column(name: 'interval', type: 'string', length: 20, enumType: RecurringIntervalType::class, options: ['default' => RecurringIntervalType::MONTH->value])]
    private RecurringIntervalType $intervalType = RecurringIntervalType::MONTH;

    #[ORM\Column(name: 'intervalCount', type: 'integer')]
    private int $intervalCount;

    #[ORM\Column(name: 'trialPeriodDays', type: 'integer', nullable: true)]
    private ?int $trialPeriodDays;

    #[ORM\Column(name: 'usageType', type: 'string', length: 20, enumType: UsageType::class)]
    private UsageType $usageType;

    /**
     * @return RecurringIntervalType
     */
    public function getIntervalType(): RecurringIntervalType
    {
        return $this->intervalType;
    }
    
    /**
     * @param null|string|RecurringIntervalType $intervalType
     * @return self
     */
    public function setIntervalType(null|string|RecurringIntervalType $intervalType): self
    {
        if (is_string($intervalType)) {
            try {
                $intervalType = RecurringIntervalType::from($intervalType);
            } catch (\ValueError) {
                $intervalType = null;
            }
        } elseif ($intervalType === null) {
            $intervalType = RecurringIntervalType::MONTH;
        }

        $this->intervalType = $intervalType;
        return $this;
    }
    
    public function getIntervalCount(): int
    {
        return $this->intervalCount;
    }
    
    public function setIntervalCount(?int $intervalCount = 1): self
    {
        $this->intervalCount = $intervalCount;
        return $this;
    }
    
    public function getTrialPeriodDays(): ?int
    {
        return $this->trialPeriodDays;
    }
    
    public function setTrialPeriodDays(?int $trialPeriodDays): self
    {
        $this->trialPeriodDays = $trialPeriodDays;
        return $this;
    }
    
    public function getUsageType(): UsageType
    {
        return $this->usageType;
    }
    
    /**
     * @param null|string|UsageType $usageType
     * @return self
     */
    public function setUsageType(null|string|UsageType $usageType): self
    {
        if (is_string($usageType)) {
            try {
                $usageType = UsageType::from($usageType);
            } catch (\ValueError) {
                $usageType = null;
            }
        }
        
        if ($usageType === null) {
            $usageType = UsageType::LICENSED;
        }
        $this->usageType = $usageType;
        return $this;
    }
    
}
