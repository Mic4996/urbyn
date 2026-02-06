<?php

namespace App\Bundles\Core\Registry\Platform\Notification;

use App\Bundles\Core\Contracts\Platform\Notification\NotificationProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class NotificationRegistry
{
    /** @param iterable<NotificationProviderInterface> $providers */
    public function __construct(
        #[AutowireIterator(tag: 'app.notification_provider')]
        private iterable $providers
    ) {}

    public function getTotalUnreadCount(): int
    {
        $total = 0;
        foreach ($this->providers as $provider) {
            if ($provider->supports()) {
                $total += $provider->getUnreadCount();
            }
        }
        return $total;
    }

    public function getAllRecent(int $limit = 9): array
    {
        $all = [];
        foreach ($this->providers as $provider) {
            if ($provider->supports()) {
                $all = array_merge($all, $provider->getRecent($limit));
            }
        }

        // Ordena por data (assumindo que as notificações têm getCreatedAt)
        usort($all, fn($a, $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        return array_slice($all, 0, $limit);
    }
}