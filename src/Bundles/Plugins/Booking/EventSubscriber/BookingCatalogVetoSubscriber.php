<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Plugins\Booking\Event\BeforeCatalogItemDeletedEvent;
use App\Bundles\Plugins\Booking\Event\BeforeCatalogItemUpdatedEvent;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Bundles\Plugins\Booking\Exception\BookingConfigurationException;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingCatalogVetoSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly BookingRepository $repository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            BeforeCatalogItemDeletedEvent::NAME => 'onBeforeCatalogItemDeleted',
            BeforeCatalogItemUpdatedEvent::NAME => 'onBeforeCatalogItemUpdated',
        ];
    }

    public function onBeforeCatalogItemDeleted(BeforeCatalogItemDeletedEvent $event): void
    {
        $item = $event->getItem();
        $workspace = $item->getCatalog()->getBooking()->getWorkspace();
        $booking = $this->repository->findOneBy(['workspace' => $workspace]);

        if (!$booking || !$booking->isActive()) return;

        // Regra: Não deletar o último item se o booking estiver ON
        if ($item->getCatalog()->getItems()->count() <= 1) {
            throw new BookingConfigurationException(
                'Ação bloqueada: O booking exige ao menos um item no catálogo. Desative o booking antes de remover este item.'
            );
        }
    }

    public function onBeforeCatalogItemUpdated(BeforeCatalogItemUpdatedEvent $event): void
    {
        $item = $event->getItem();
        $booking = $item->getCatalog()->getBooking(); // Se houver relação direta

        if (!$booking || !$booking->isActive()) return;

        // Regra: Não desativar o último item disponível
        if (!$item->isAvailable()) {
            $hasOtherActive = false;
            foreach ($item->getCatalog()->getItems() as $catalogItem) {
                if ($catalogItem !== $item && $catalogItem->isAvailable()) {
                    $hasOtherActive = true;
                    break;
                }
            }

            if (!$hasOtherActive) {
                throw new BookingConfigurationException(
                    'Ação bloqueada: Você não pode desativar o último item disponível com o catálogo ativo.'
                );
            }
        }
    }
}