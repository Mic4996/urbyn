<?php

namespace App\Bundles\SupportBundle\Repository;

use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Bundles\SupportBundle\Enum\TicketPriority;
use App\Bundles\SupportBundle\Enum\TicketStatus;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Doctrine\ORM\Tools\Pagination\Paginator;

class SupportTicketRepository extends ServiceEntityRepository
{

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SupportTicket::class);
    }

    public function getPaginatedTickets(
        User $user,
        TicketPriority $priority,
        int $currentPage = 1, 
        int $limitRows = 10
    ): array {
        $queryBuilder = $this->createQueryBuilder('t')
            ->where('t.user = :user')
            ->andWhere('t.priority = :priority')
            ->setParameter('user', $user)
            ->setParameter('priority', $priority)
            ->orderBy('t.modifiedAt', 'DESC')
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows);

        // Usa o Paginator do Doctrine
        $paginator = new Paginator($queryBuilder, true);

        $totalRows = count($paginator);
        $tickets = iterator_to_array($paginator);

        return [
            'tickets' => $tickets,
            'totalRows' => $totalRows,
        ];
    }

    /**
     * Conta quantos tickets "não resolvidos" um determinado utilizador possui.
     * Um ticket é considerado "não resolvido" se o seu status não for RESOLVED ou CLOSED.
     *
     * @param User $user O utilizador a ser verificado.
     * @return int O número de tickets em aberto.
     */
    public function countActiveTicketsForUser(User $user, TicketPriority $priority): int
    {
        // Define os status que consideramos como "terminados"
        $finishedStatuses = [
            TicketStatus::RESOLVED,
            TicketStatus::CLOSED,
        ];

        // Cria uma query para contar os tickets do utilizador
        // cujo status NÃO ESTÁ na lista de status terminados.
        return (int) $this->createQueryBuilder('t')
            ->select('COUNT(t.id)')
            ->where('t.user = :user')
            ->andWhere('t.status NOT IN (:finishedStatuses)')
            ->andWhere('t.priority = :priority')
            ->setParameter('user', $user)
            ->setParameter('finishedStatuses', $finishedStatuses)
            ->setParameter('priority', $priority)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * Encontra O ticket ativo mais recente para um determinado utilizador.
     * Um ticket é considerado "ativo" se o seu status não for RESOLVED ou CLOSED.
     * Retorna a entidade SupportTicket ou null se nenhum for encontrado.
     *
     * @param User $user O utilizador a ser verificado.
     * @return SupportTicket|null
     */
    public function findActiveTicketForUser(User $user, TicketPriority $priority): ?SupportTicket
    {
        $finishedStatuses = [
            TicketStatus::RESOLVED,
            TicketStatus::CLOSED,
        ];

        return $this->createQueryBuilder('t')
            ->where('t.user = :user')
            ->andWhere('t.status NOT IN (:finishedStatuses)')
            ->andWhere('t.priority = :priority')
            ->setParameter('user', $user)
            ->setParameter('finishedStatuses', $finishedStatuses)
            ->setParameter('priority', $priority)
            ->orderBy('t.modifiedAt', 'DESC')
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Obtém todos os tickets de forma paginada para o painel de administração.
     */
    public function findAllPaginated(int $currentPage = 1, int $limitRows = 15): Paginator
    {
        $query = $this->createQueryBuilder('t')
            ->orderBy('t.modifiedAt', 'DESC') // Ordena pelos mais recentes
            ->setFirstResult(($currentPage - 1) * $limitRows)
            ->setMaxResults($limitRows)
            ->getQuery();

        return new Paginator($query, true);
    }

    /**
     * Encontra todos os tickets que estão resolvidos ou fechados
     * e cuja última modificação foi há mais de um número específico de dias.
     *
     * @param int $daysOld O número de dias de inatividade para um ticket ser considerado "antigo".
     * @return SupportTicket[]
     */
    public function findOldClosedTickets(int $daysOld): array
    {
        // Define os status que consideramos como "terminados".
        $finishedStatuses = [
            TicketStatus::RESOLVED,
            TicketStatus::CLOSED,
        ];

        // Cria um objeto de data para "8 dias atrás".
        $thresholdDate = new \DateTimeImmutable("-{$daysOld} days");

        return $this->createQueryBuilder('t')
            // Seleciona os tickets cujo status está na nossa lista de terminados.
            ->where('t.status IN (:finishedStatuses)')
            // E cuja data da última modificação seja MAIS ANTIGA que a nossa data limite.
            ->andWhere('t.modifiedAt < :thresholdDate')
            ->setParameter('finishedStatuses', $finishedStatuses)
            ->setParameter('thresholdDate', $thresholdDate)
            ->getQuery()
            ->getResult();
    }
}