<?php
// src/Service/Subscription/StatusBehaviorRegistry.php
namespace App\Service\Subscription;

use App\Context\UserContext;
use App\DTO\Subscription\SubscriptionDTO;
use App\Enum\ProductProfileType;
use App\Enum\SubscriptionStatus;
use App\Service\Subscription\Behavior\StatusBehaviorInterface;

class StatusBehaviorRegistry
{
    /**
     * @var array<string, StatusBehaviorInterface>
     */
    private array $behaviors = [];

    public function __construct(
        iterable $behaviors,
        private SubscriptionFeatureChecker $subscriptionFeatureChecker,
        private UserContext $userContext)
    {
        foreach ($behaviors as $behavior) {
            if (!$behavior instanceof StatusBehaviorInterface) {
                throw new \InvalidArgumentException(sprintf(
                    'Comportamento inválido: %s não implementa StatusBehaviorInterface.',
                    get_class($behavior)
                ));
            }

            $this->behaviors[$behavior->getHandledStatus()->value] = $behavior;
        }
    }

    /**
     * Retorna o comportamento atual com base no status da assinatura.
     *
     * @return StatusBehaviorInterface|null
     */
    public function getCurrent(): ?StatusBehaviorInterface
    {
        $subscription = $this->userContext->getSubscription();
    
        $status = $subscription?->getSubscriptionStatus() ?? SubscriptionStatus::NONE;
        $behavior = $this->behaviors[$status->value] ?? null;
    
        if ($behavior && $subscription) {
            $behavior->setSubscription($subscription);
        }
    
        return $behavior;
    }

    public function getSubscription(): ?SubscriptionDTO
    {
        $subscription = $this->userContext->getSubscription();
        if (!$subscription) {
            return null;
        }

        return new SubscriptionDTO($subscription, $this->subscriptionFeatureChecker);
    }

    public function allowsUsage(): bool {
        $subscription = $this->userContext->getSubscription();
        return $subscription !== null && in_array(
            $subscription->getSubscriptionStatus(),
            [
                SubscriptionStatus::ACTIVE,
                SubscriptionStatus::TRIALING,
                SubscriptionStatus::PAST_DUE,
            ],
            true
        );
    }

    public function getProductProfileType(): ?ProductProfileType
    {
        return $this->userContext->getSubscription()?->getProduct()?->getProductProfileType();
    }
    
    public function isConfigurationBlocked(): bool
    {
        return !$this->allowsUsage();
    }
    
    /**
     * @return StatusBehaviorInterface[]
     */
    public function getAll(): array
    {
        return array_values($this->behaviors);
    }
}
