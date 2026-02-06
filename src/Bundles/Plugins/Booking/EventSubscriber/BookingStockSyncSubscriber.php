<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Plugins\Booking\Enum\ItemUpdateSource;
use App\Bundles\Plugins\Booking\Event\BookingStockEvent;
use App\Bundles\Plugins\Booking\Repository\ItemRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingStockSyncSubscriber implements EventSubscriberInterface
{
public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ItemRepository $itemRepository
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            BookingStockEvent::class => 'onStockSync',
        ];
    }

    public function onStockSync(BookingStockEvent $event): void
    {
        /**
         * Busca a versão mais recente do item no banco
         * @var Item|null $item
         * */ 
        $item = $this->itemRepository->find($event->getItemId());

        if (!$item || $event->getDelta() === 0) {
            return;
        }

        $newStock = $item->getQuantityAvailable() + $event->getDelta();
        $item->setQuantityAvailable($newStock);
        $item->setLastUpdateSource(ItemUpdateSource::SYSTEM_STOCK);

        if ($newStock < $item->getMinQuantity()) {
            $item->setIsAvailable(false);
        } elseif ($newStock >= $item->getMinQuantity() && $item->getMinQuantity() > 0) {
            $bookingConfig = $item->getCatalog()->getBooking();
            if ($bookingConfig->isAutoReactivateStock()) {
                $item->setIsAvailable(true);
            }
        }
        
        // Persistir alteração
        $this->em->persist($item);
        // O flush será feito pelo Transactional Wrapper do Service chamador
    }
}