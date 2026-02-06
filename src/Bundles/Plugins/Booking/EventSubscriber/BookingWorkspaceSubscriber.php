<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Event\Workspace\WorkspaceStateChangedEvent;
use App\Bundles\Core\Validator\Workspace\Guard\Plugin\PluginStateGuard;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingWorkspaceSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly BookingRepository $repository,
        private readonly PluginStateGuard $pluginGuard,
        private readonly EntityManagerInterface $em
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            WorkspaceStateChangedEvent::NAME => 'onWorkspaceStateChanged',
        ];
    }

    public function onWorkspaceStateChanged(WorkspaceStateChangedEvent $event): void
    {
        // Só agimos se o Workspace estiver sendo DESATIVADO
        if ($event->isActive() === false) {

            $booking = $this->repository->findOneBy(['workspace' => $event->getWorkspaceId()]);
            
            // Só tentamos desativar se o plugin já não estiver desativado
            if ($booking && $booking->isActive()) {

                // VALIDAÇÃO: Verifica se o plugin PODE ser desativado (ex: pedidos pendentes)
                // Passamos 'false' como targetState pois o objetivo é desativar.
                $this->pluginGuard->checkTransition(
                    $booking->getWorkspace(), 
                    'booking', 
                    false 
                );

                $booking->setIsActive(false);
                $this->em->persist($booking);
                $this->em->flush();
            }
        }
    }
}