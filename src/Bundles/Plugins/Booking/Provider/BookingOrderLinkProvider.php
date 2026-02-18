<?php

namespace App\Bundles\Plugins\Booking\Provider;

use App\Bundles\OrderBundle\OrderLinkProvider\OrderLinkProviderInterface;
use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use App\Entity\Abstracts\AbstractOrder;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AutoconfigureTag('app.order_link_provider')]
class BookingOrderLinkProvider implements OrderLinkProviderInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}

    public function supports(AbstractOrder $order): bool
    {
        return $order instanceof BookingOrder;
    }

    public function getClientLink(AbstractOrder $order): string
    {
        return $this->urlGenerator->generate('user.purchases.details', [
            'id' => $order->getId()
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    public function getAdminLink(AbstractOrder $order): string
    {
        return $this->urlGenerator->generate('booking_manager.orders.details', [
            'order' => $order->getId()
            ], UrlGeneratorInterface::ABSOLUTE_URL);
    }
}