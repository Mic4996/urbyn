<?php

namespace App\Bundles\Plugins\Booking\EventSubscriber;

use App\Bundles\Core\Event\Workspace\PluginInstalledEvent;
use App\Bundles\Core\Event\Workspace\PluginUninstalledEvent;
use App\Bundles\Plugins\Booking\BookingKernel;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

class BookingInstallationSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BookingKernel $bookingKernel
    ) {}

    public static function getSubscribedEvents(): array
    {
        return [
            PluginInstalledEvent::NAME => 'onPluginInstalled',
            PluginUninstalledEvent::NAME => 'onPluginUninstalled',
        ];
    }

    public function onPluginInstalled(PluginInstalledEvent $event): void
    {
        $installation = $event->getInstallation();
        
        if ($installation->getPluginKernelSync()->getIdentifier() === $this->bookingKernel->getIdentifier()) {
            $this->bookingKernel->provisionData($this->em, $installation);
        }
    }

    public function onPluginUninstalled(PluginUninstalledEvent $event): void
    {
        $installation = $event->getInstallation();
        
        if ($installation->getPluginKernelSync()->getIdentifier() === $this->bookingKernel->getIdentifier()) {
            $this->bookingKernel->clearData($this->em, $installation->getWorkspaceProfile());
        }
    }
}