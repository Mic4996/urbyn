<?php

namespace App\Bundles\SupportBundle\Entity;

use App\Bundles\SupportBundle\Repository\ChatPresenceRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChatPresenceRepository::class)]
#[ORM\Table(name: 'bundle_support__chat_presence')]
class ChatPresence
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: SupportTicket::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?SupportTicket $ticket = null;

    /**
     * Guarda o timestamp da última pulsação (heartbeat) do UTILIZADOR.
     * É usado para saber se o cliente está com a página do chat aberta.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $userLastSeenAt = null;

    /**
     * Guarda o timestamp da última pulsação (heartbeat) do ADMINISTRADOR.
     * É usado para saber se um admin está a ver ativamente o chat no painel.
     */
    #[ORM\Column(type: 'datetime_immutable', nullable: true)]
    private ?\DateTimeImmutable $adminLastSeenAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?SupportTicket
    {
        return $this->ticket;
    }

    public function setTicket(SupportTicket $ticket): static
    {
        $this->ticket = $ticket;
        return $this;
    }

    public function getUserLastSeenAt(): ?\DateTimeImmutable
    {
        return $this->userLastSeenAt;
    }

    public function setUserLastSeenAt(?\DateTimeImmutable $userLastSeenAt): static
    {
        $this->userLastSeenAt = $userLastSeenAt;
        return $this;
    }

    public function getAdminLastSeenAt(): ?\DateTimeImmutable
    {
        return $this->adminLastSeenAt;
    }

    public function setAdminLastSeenAt(?\DateTimeImmutable $adminLastSeenAt): static
    {
        $this->adminLastSeenAt = $adminLastSeenAt;
        return $this;
    }
}