<?php

namespace App\Bundles\SupportBundle\Entity;

use App\Bundles\SupportBundle\Enum\TicketEventType;
use App\Bundles\SupportBundle\Repository\TicketEventRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: TicketEventRepository::class)]
#[ORM\Table(name: 'bundle_support__ticket_events')]
#[ORM\HasLifecycleCallbacks]
class TicketEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * O ticket de suporte ao qual este evento pertence.
     */
    #[ORM\ManyToOne(targetEntity: SupportTicket::class, inversedBy: 'events')]
    #[ORM\JoinColumn(name: 'ticket_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private ?SupportTicket $ticket = null;

    /**
     * O tipo de evento que ocorreu.
     */
    #[ORM\Column(type: 'string', length: 50, enumType: TicketEventType::class, nullable: false)]
    private TicketEventType $eventType;

    /**
     * Guarda dados adicionais sobre o evento em formato JSON.
     */
    #[ORM\Column(type: 'json', nullable: true)]
    private ?array $payload = null;

    /**
     * A data e hora em que o evento foi criado.
     */
    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?SupportTicket
    {
        return $this->ticket;
    }

    public function setTicket(?SupportTicket $ticket): self
    {
        $this->ticket = $ticket;
        return $this;
    }

    public function getEventType(): TicketEventType
    {
        return $this->eventType;
    }

    public function setEventType(TicketEventType $eventType): self
    {
        $this->eventType = $eventType;
        return $this;
    }

    public function getPayload(): ?array
    {
        return $this->payload;
    }

    public function setPayload(?array $payload): self
    {
        $this->payload = $payload;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}
