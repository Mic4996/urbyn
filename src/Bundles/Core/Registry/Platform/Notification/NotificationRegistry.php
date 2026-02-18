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

/*     public function getAllRecent(int $limit = 9): array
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
    } */

    public function getAllRecent(int $limit = 9): array
    {
        $all = [];
        foreach ($this->providers as $provider) {
            if ($provider->supports()) {
                // Pegamos um pouco mais (ex: 30) para garantir que temos o que agrupar
                $all = array_merge($all, $provider->getRecent(30)); 
            }
        }

        // 1. Ordena por data decrescente
        usort($all, fn($a, $b) => $b->getCreatedAt() <=> $a->getCreatedAt());

        // 2. Agrupamento lógico
        $aggregated = [];
        $keys = [];

        foreach ($all as $notification) {
            // Chave baseada no Título + Link para agrupar as notificações do mesmo pedido
            $groupKey = md5($notification->getTitle() . $notification->getLink());

            if (!isset($keys[$groupKey])) {
                $keys[$groupKey] = count($aggregated);
                $aggregated[] = [
                    'entity' => $notification,
                    'count' => 1,
                    'isRead' => $notification->isRead()
                ];
            } else {
                $index = $keys[$groupKey];
                $aggregated[$index]['count']++;
                // Se houver uma única não lida, o grupo inteiro é marcado como não lido no dropdown
                if (!$notification->isRead()) {
                    $aggregated[$index]['isRead'] = false;
                }
            }

            // Para o dropdown, paramos quando atingir o limite visual
            if (count($aggregated) >= $limit) break;
        }

        return $aggregated;
    }
}