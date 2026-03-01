<?php

namespace App\Service\Subscription;

use App\Entity\Subscription;
use App\Enum\SubscriptionStatus;
use App\Provider\UserProvider;
use App\Service\Subscription\Behavior\StatusBehaviorInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class StatusBehaviorRegistry
{
    /**
     * @var array<string, StatusBehaviorInterface>
     */
    private array $behaviors = [];

    public function __construct(
        #[AutowireIterator(tag: 'app.subscription_status_behavior')]
        iterable $behaviors,
        private UserProvider $userProvider,
    )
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
     * Retorna o status behavior baseado na assinatura do usuário.
     *
     * @return StatusBehaviorInterface|null
     */
    public function getStatusBehavior(): ?StatusBehaviorInterface
    {
        /** @var Subscription|null $subscription */
        $subscription = $this->userProvider->getSubscription();
    
        $status = $subscription?->getStatus() ?? SubscriptionStatus::NONE;
        $behavior = $this->behaviors[$status->value] ?? null;
    
        if ($behavior && $subscription) {
            $behavior->setSubscription($subscription);
        }
    
        return $behavior;
    }
}
