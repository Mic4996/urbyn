<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Plugins\Booking\Entity\BookableItem;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Form\OrderItemFormType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class OrderFormFactory
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $urlGenerator
    ) {
    }

    public function createNamedOrderItemForm(string $id, BookableItem $item, Catalog $catalog): FormInterface
    {
        return $this->formFactory->createNamed(
            'order_item_form_' . $id,
            OrderItemFormType::class,
            null,
            [
                'action' => $this->urlGenerator->generate('booking_client.list.add_item', [
                    'commercial_handle_id' => $catalog->getWorkspace()->getHandle(),
                    'item_id' => $id,
                ]),
                'bookable_item' => $item,
                'catalog' => $catalog,
            ]
        );
    }
}
