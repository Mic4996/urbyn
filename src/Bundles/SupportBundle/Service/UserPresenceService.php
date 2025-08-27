<?php

namespace App\Bundles\SupportBundle\Service;

use App\Bundles\SupportBundle\Entity\ChatPresence;
use App\Bundles\SupportBundle\Entity\SupportTicket;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class UserPresenceService
{
    private const PRESENCE_EXPIRATION_SECONDS = 30;

    public function __construct(
        private readonly EntityManagerInterface $em
    ) {}

    /**
     * Marca a presença de um utilizador (seja admin ou cliente) num ticket.
     */
    public function markPresence(SupportTicket $ticket, User $user): void
    {
        $presence = $this->em->getRepository(ChatPresence::class)->findOneBy(['ticket' => $ticket]);

        if (!$presence) {
            $presence = new ChatPresence();
            $presence->setTicket($ticket);
        }

        // Verifica se o utilizador é um admin e atualiza o campo correto
        if (in_array('ROLE_ADMIN', $user->getRoles())) {
            $presence->setAdminLastSeenAt(new \DateTimeImmutable());
        } else {
            $presence->setUserLastSeenAt(new \DateTimeImmutable());
        }
        $this->em->persist($presence);
        $this->em->flush();
    }

    /**
     * Verifica se o CLIENTE está ativo no chat de um ticket.
     */
    public function isUserActiveInTicket(SupportTicket $ticket): bool
    {
        /** @var ChatPresence $presence */
        $presence = $this->em->getRepository(ChatPresence::class)->findOneBy(['ticket' => $ticket]);

        if (!$presence) {
            return false;
        }

        $lastSeen = $presence->getUserLastSeenAt();
        if (!$lastSeen) {
            return false;
        }

        $secondsSinceLastHeartbeat = (new \DateTimeImmutable())->getTimestamp() - $lastSeen->getTimestamp();
        return $secondsSinceLastHeartbeat < self::PRESENCE_EXPIRATION_SECONDS;
    }

    /**
     * Verifica se um ADMIN está ativo no chat de um ticket.
     */
    public function isAdminActiveInTicket(SupportTicket $ticket): bool
    {
        /** @var ChatPresence $presence */
        $presence = $this->em->getRepository(ChatPresence::class)->findOneBy(['ticket' => $ticket]);

        if (!$presence) {
            return false;
        }

        $lastSeen = $presence->getAdminLastSeenAt();
        if (!$lastSeen) {
            return false;
        }
        $secondsSinceLastHeartbeat = (new \DateTimeImmutable())->getTimestamp() - $lastSeen->getTimestamp();
        return $secondsSinceLastHeartbeat < self::PRESENCE_EXPIRATION_SECONDS;
    }
}