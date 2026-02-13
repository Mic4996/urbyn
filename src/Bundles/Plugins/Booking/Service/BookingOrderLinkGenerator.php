<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\BookingOrder;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class BookingOrderLinkGenerator
{
    public function __construct(private readonly UrlGeneratorInterface $urlGenerator) {}

    public function generateClientLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getClientDetailRoute(), ['id' => $order->getId()]);
    }

    public function generateAdminLink(BookingOrder $order): string
    {
        return $this->urlGenerator->generate($order->getManagerDetailRoute(), ['order' => $order->getId()]);
    }
}