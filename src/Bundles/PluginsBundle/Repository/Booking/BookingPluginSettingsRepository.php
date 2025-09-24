<?php

namespace App\Bundles\PluginsBundle\Repository\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookingPluginSettings;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<BookingPluginSettings>
 *
 * @method BookingPluginSettings|null find($id, $lockMode = null, $lockVersion = null)
 * @method BookingPluginSettings|null findOneBy(array $criteria, array $orderBy = null)
 * @method BookingPluginSettings[]    findAll()
 * @method BookingPluginSettings[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class BookingPluginSettingsRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, BookingPluginSettings::class);
    }

    /**
     * @param BookingPluginSettings $entity
     * @param bool $flush
     * @return void
     */
    public function save(BookingPluginSettings $entity, bool $flush = false): void
    {
        $this->getEntityManager()->persist($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }

    /**
     * @param BookingPluginSettings $entity
     * @param bool $flush
     * @return void
     */
    public function remove(BookingPluginSettings $entity, bool $flush = false): void
    {
        $this->getEntityManager()->remove($entity);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
