<?php

namespace App\Bundles\SupportBundle\Repository;

use App\Bundles\SupportBundle\Entity\SupportMessage;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

class SupportMessageRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SupportMessage::class);
    }

    /**
     * Encontra todas as mensagens de um ticket que foram criadas depois de um determinado ID.
     *
     * @param SupportTicket $ticket O ticket do qual buscar as mensagens.
     * @param int $lastId O ID da última mensagem que o cliente já possui.
     * @return SupportMessage[] Retorna um array de entidades SupportMessage.
     */
    public function findMessagesSince(SupportTicket $ticket, int $lastId): array
    {
        return $this->createQueryBuilder('m')
            ->andWhere('m.ticket = :ticket')
            ->andWhere('m.id > :lastId')
            ->setParameter('ticket', $ticket)
            ->setParameter('lastId', $lastId)
            ->orderBy('m.id', 'ASC') // Garante que as mensagens venham na ordem correta
            ->getQuery()
            ->getResult();
    }
}