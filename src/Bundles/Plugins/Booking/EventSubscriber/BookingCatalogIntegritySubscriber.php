<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Plugins\Booking\Entity\Item;
use App\Bundles\Core\Entity\Notification;
use App\Bundles\Core\Service\NotificationService;
use App\Bundles\Plugins\Booking\Enum\ItemUpdateSource;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\Common\EventSubscriber;
use Doctrine\ORM\Events;
use Doctrine\Persistence\Event\LifecycleEventArgs;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\PostUpdateEventArgs;

#[AsDoctrineListener(event: Events::postUpdate, connection: 'default')]
#[AsDoctrineListener(event: Events::postRemove, connection: 'default')]
class BookingCatalogIntegritySubscriber implements EventSubscriber
{
    public function __construct(
        private readonly NotificationService $notificationService
    ) {}

    public function getSubscribedEvents(): array
    {
        return [
            Events::postUpdate,
            Events::postRemove,
        ];
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        if (!$entity instanceof Item) {
            return;
        }

        // Só validamos a saúde do plugin se a alteração veio de um (Admin)
        // Se veio do estoque, deixamos o plugin rodar normalmente
        if ($entity->getLastUpdateSource() === ItemUpdateSource::ADMIN) {
            $this->checkBookingHealth($entity, $args->getObjectManager());
        }
    }

    public function postRemove(LifecycleEventArgs $args): void
    {
        $entity = $args->getObject();
        if ($entity instanceof Item) {
            $this->checkBookingHealth($entity, $args->getObjectManager());
        }
    }

    private function checkBookingHealth(Item $item, EntityManagerInterface $em): void
    {
        $catalog = $item->getCatalog();
        $booking = $catalog?->getBooking();

        if (!$booking || !$booking->isActive()) {
            return;
        }

        $hasActiveItems = false;
        foreach ($catalog->getItems() as $activeItem) {
            if ($activeItem->isAvailable()) {
                $hasActiveItems = true;
                break;
            }
        }

        if (!$hasActiveItems) {
            $booking->setIsActive(false);
            $em->persist($booking);
            // Notificamos o Workspace sobre a desativação automática
            $this->notificationService->notifyWorkspace(
                $booking->getWorkspace()->getId(),
                'Plugin Booking Suspenso',
                'O plugin de agendamento foi desativado automaticamente porque não existem mais itens disponíveis no seu catálogo.',
                Notification::TYPE_WARNING
            );
        }
    }
}