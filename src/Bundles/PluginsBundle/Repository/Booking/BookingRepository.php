<?php

namespace App\Bundles\PluginsBundle\Repository\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\Booking;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Booking>
 *
 * @method Booking|null find($id, $lockMode = null, $lockVersion = null)
 * @method Booking|null findOneBy(array $criteria, array $orderBy = null)
 * @method Booking[]    findAll()
 * @method Booking[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BookingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Booking::class);
    }

    /**
     * Salva uma reserva no banco de dados.
     * @param Booking $booking A entidade Booking a ser salva.
     * @param bool $flush Se deve ou não dar flush no EntityManager.
     * @return void
     */
    public function save(Booking $booking, bool $flush = false): void
    {
        $this->getEntityManager()->persist($booking);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * Remove uma reserva do banco de dados.
     * @param Booking $booking A entidade Booking a ser removida.
     * @param bool $flush Se deve ou não dar flush no EntityManager.
     * @return void
     */
    public function remove(Booking $booking, bool $flush = false): void
    {
        $this->getEntityManager()->remove($booking);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
