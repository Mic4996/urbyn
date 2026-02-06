<?php

namespace App\Bundles\Plugins\Booking\Provider;

use App\Bundles\Plugins\Booking\BookingConfig;
use App\Bundles\Plugins\Booking\Entity\Booking;
use App\Bundles\Plugins\Booking\Entity\Catalog;
use App\Bundles\Plugins\Booking\Repository\BookingRepository;
use App\Provider\WorkspaceProfileProvider;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

class BookingProvider 
{
    // Variáveis para armazenar o cache em memória (Request Scope)
    private ?Booking $cachedBooking = null;
    private ?Catalog $cachedCatalog = null;

    public function __construct(
        private readonly WorkspaceProfileProvider $workspaceProfileProvider,
        private readonly BookingRepository $bookingRepository,
        private readonly BookingConfig $bookingConfig,
        private readonly EntityManagerInterface $em,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * Retorna a configuração interna do plugin.
     */
    public function getBookingConfig(): BookingConfig {
        return $this->bookingConfig;
    }

    /**
     * Retorna a configuração do plugin com cache em memória.
     */
    public function getBooking(): Booking
    {
        // Se já buscamos nesta requisição, retorna o cache
        if ($this->cachedBooking !== null) {
            return $this->cachedBooking;
        }

        $profile = $this->workspaceProfileProvider->getProfile();
        
        if (!$profile) {
            throw new \RuntimeException('Contexto de Workspace não encontrado.');
        }

        $booking = $this->bookingRepository->findOneBy(['workspace' => $profile]);

        if (!$booking) {
            $booking = $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($profile) {
                $this->logger->info('Provisionando nova configuração de Booking para o workspace.', [
                    'workspaceId' => $profile->getId(),
                ]);

                $newBooking = new Booking();
                $newBooking->setWorkspace($profile);
                
                $em->persist($newBooking);
                return $newBooking;
            });
        }

        return $this->cachedBooking = $booking;
    }

    /**
     * Retorna o catálogo com cache em memória.
     */
    public function getCatalog(): Catalog
    {
        if ($this->cachedCatalog !== null) {
            return $this->cachedCatalog;
        }

        $booking = $this->getBooking();
        $catalog = $booking->getCatalog();

        if (!$catalog) {
            $catalog = $this->em->wrapInTransaction(function (EntityManagerInterface $em) use ($booking) {
                $newCatalog = new Catalog();
                $newCatalog->setBooking($booking);
                $booking->setCatalog($newCatalog);
                
                $em->persist($newCatalog);
                return $newCatalog;
            });
        }

        return $this->cachedCatalog = $catalog;
    }

    /**
     * Atalho que também se beneficia do cache.
     */
    public function hasBooking(): bool
    {
        if ($this->cachedBooking !== null) {
            return true;
        }

        $profile = $this->workspaceProfileProvider->getProfile();
        if (!$profile) return false;

        return (bool) $this->bookingRepository->count(['workspace' => $profile]);
    }

    /**
     * Verifica se o plugin está ativo.
     */
    public function isActive(): bool
    {
        $booking = $this->getBooking();
        return $booking ? $booking->isActive() : false;
    }
}