<?php

namespace App\Bundles\Plugins\Booking\Service;

use App\Bundles\Core\Form\Platform\ActionTokenType;
use App\Bundles\Core\Service\Platform\QuantityProcessor;
use App\Bundles\Plugins\Booking\Dto\ShoppingListItemDto;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Entity\ShoppingListItem;
use App\Bundles\Plugins\Booking\Form\ShoppingListItemType;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

class ShoppingListItemFormFactory
{
    public function __construct(
        private readonly FormFactoryInterface $formFactory,
        private readonly UrlGeneratorInterface $urlGenerator,
        private readonly QuantityProcessor $quantityProcessor
    ) {
    } 

    public function createNamedItemAddForm(string $id, Item $item, Booking $booking): FormInterface
    {
        return $this->formFactory->createNamed(
            'item_form_' . $id,
            ShoppingListItemType::class,
            null,
            [
                'action' => $this->urlGenerator->generate('booking_client.shopping_list.add_item', [
                    'workspace_profile_slug' => $booking->getWorkspace()->getSlug(),
                    'item' => $id,
                ]),
                'item' => $item,
                'booking' => $booking,
            ]
        );
    }

    public function createNamedItemRemoveForm(string $id, string $workspaceProfileSlug): FormInterface
    {
        return $this->formFactory->createNamed(
            'item_delete_' . $id,
            ActionTokenType::class,
            null,
            [
                'action' => $this->urlGenerator->generate('booking_client.shopping_list.remove_item', [
                    'workspace_profile_slug' => $workspaceProfileSlug,
                    'item' => $id,
                ])
            ]
        );
    }

    public function createNamedItemUpdateForm(ShoppingListItem $listItem, Booking $booking): FormInterface
    {
        // Criamos o Dto a partir da entidade atual
        $dto = ShoppingListItemDto::fromEntity($listItem, $this->quantityProcessor);

        return $this->formFactory->createNamed(
            'item_update_' . $listItem->getId(),
            ShoppingListItemType::class,
            $dto,
            [
                'action' => $this->urlGenerator->generate('booking_client.shopping_list.update_item', [
                    'workspace_profile_slug' => $booking->getWorkspace()->getSlug(),
                    'item' => $listItem->getId(),
                ]),
                'item' => $listItem->getItem(),
                'booking' => $booking,
            ]
        );
    }
}
