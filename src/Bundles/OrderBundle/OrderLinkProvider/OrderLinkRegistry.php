<?php

namespace App\Bundles\OrderBundle\OrderLinkProvider;

use App\Entity\Abstracts\AbstractOrder;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class OrderLinkRegistry
{
    /**
     * @param iterable<OrderLinkProviderInterface> $providers
     */
    public function __construct(
        #[AutowireIterator('app.order_link_provider')]
        private readonly iterable $providers
    ) {}

    public function getClientLink(AbstractOrder $order): ?string
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($order)) {
                return $provider->getClientLink($order);
            }
        }
        return null;
    }
    
    public function getAdminLink(AbstractOrder $order): ?string
    {
        foreach ($this->providers as $provider) {
            if ($provider->supports($order)) {
                return $provider->getAdminLink($order);
            }
        }
        return null;
    }
}