<?php

namespace App\Bundles\SupportBundle\Entity;

use App\Bundles\SupportBundle\Enum\TicketClaimSource;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use App\Bundles\SupportBundle\Enum\TicketPriority;
use App\Bundles\SupportBundle\Enum\TicketStatus;
use App\Bundles\SupportBundle\Enum\TicketType;
use App\Bundles\SupportBundle\Repository\SupportTicketRepository;
use App\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SupportTicketRepository::class)]
#[ORM\Table(name: 'bundle_support__support_tickets')]
#[ORM\HasLifecycleCallbacks]
class SupportTicket
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * @var User|null O admin que assumiu a responsabilidade por este ticket.
     */
    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'assigned_admin_id', referencedColumnName: 'id', nullable: true)]
    private ?User $assignedAdmin = null;

    /**
     * @var string|null Armazena o ID da mensagem de notificação enviada ao grupo do Telegram.
     */
    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $telegramNotificationId = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(type: 'string', name: 'subject', length: 100)]
    private string $subject;
    
    #[ORM\Column(type: 'string', name: 'status', enumType: TicketStatus::class)]
    private TicketStatus $status;

    #[ORM\Column(type: 'string', name: 'priority', enumType: TicketPriority::class)]
    private TicketPriority $priority;

    /**
     * O tipo de ticket, que define o seu canal de origem (Chat ou E-mail).
     */
    #[ORM\Column(type: 'string', length: 50, enumType: TicketType::class)]
    private TicketType $type;

    #[ORM\Column(type: 'datetime', name: 'modifiedAt')]
    private \DateTimeInterface $modifiedAt;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    /**
     * Regista onde o ticket foi assumido (Telegram ou Painel).
     * É anulável porque um ticket não tem origem de atribuição até ser assumido.
     */
    #[ORM\Column(type: 'string', length: 50, enumType: TicketClaimSource::class, nullable: true)]
    private ?TicketClaimSource $claimedVia = null;

    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: SupportMessage::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $messages;

    /**
     * @var Collection<int, TicketEvent> A coleção de eventos de log para este ticket.
     */
    #[ORM\OneToMany(mappedBy: 'ticket', targetEntity: TicketEvent::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    private Collection $events;

    public function __construct()
    {
        $this->messages = new ArrayCollection();
        $this->events = new ArrayCollection();
        $this->status = TicketStatus::AWAITING_SUPPORT;
        $this->priority = TicketPriority::NORMAL;
        // Por padrao, um novo ticket é considerado do tipo Chat,
        // mas isto será anulado quando for criado a partir do formulário de e-mail.
        $this->type = TicketType::CHAT;
    }

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTime();
        $this->modifiedAt = new \DateTime();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTime();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getSubject(): string
    {
        return $this->subject;
    }

    public function setSubject(string $subject): self
    {
        $this->subject = $subject;
        return $this;
    }

    public function getStatus(): TicketStatus
    {
        return $this->status;
    }

    public function setStatus(TicketStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getPriority(): TicketPriority
    {
        return $this->priority;
    }

    public function setPriority(TicketPriority $priority): self
    {
        $this->priority = $priority;
        return $this;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTime $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getModifiedAt(): \DateTimeInterface
    {
        return $this->modifiedAt;
    }

    public function setModifiedAt(\DateTime $modifiedAt): self
    {
        $this->modifiedAt = $modifiedAt;
        return $this;
    }

    /**
     * @return Collection<int, SupportMessage>
     */
    public function getMessages(): Collection
    {
        return $this->messages;
    }

    public function addMessage(SupportMessage $message): static
    {
        if (!$this->messages->contains($message)) {
            $this->messages->add($message);
            $message->setTicket($this);
        }

        return $this;
    }

    public function removeMessage(SupportMessage $message): static
    {
        if ($this->messages->removeElement($message)) {
            // set the owning side to null (unless already changed)
            if ($message->getTicket() === $this) {
                $message->setTicket(null);
            }
        }

        return $this;
    }

    public function getAssignedAdmin(): ?User
    {
        return $this->assignedAdmin;
    }

    public function setAssignedAdmin(?User $assignedAdmin): self
    {
        $this->assignedAdmin = $assignedAdmin;
        return $this;
    }

    public function getTelegramNotificationId(): ?string
    {
        return $this->telegramNotificationId;
    }

    public function setTelegramNotificationId(?string $telegramNotificationId): self
    {
        $this->telegramNotificationId = $telegramNotificationId;
        return $this;
    }

    /**
     * @return Collection<int, TicketEvent>
     */
    public function getEvents(): Collection
    {
        return $this->events;
    }

    public function addEvent(TicketEvent $event): static
    {
        if (!$this->events->contains($event)) {
            $this->events->add($event);
            $event->setTicket($this);
        }

        return $this;
    }

    public function removeEvent(TicketEvent $event): static
    {
        if ($this->events->removeElement($event)) {
            // set the owning side to null (unless already changed)
            if ($event->getTicket() === $this) {
                $event->setTicket(null);
            }
        }

        return $this;
    }

    public function getType(): TicketType
    {
        return $this->type;
    }

    public function setType(TicketType $type): static
    {
        $this->type = $type;
        return $this;
    }

    public function getClaimedVia(): ?TicketClaimSource
    {
        return $this->claimedVia;
    }

    public function setClaimedVia(?TicketClaimSource $claimedVia): static
    {
        $this->claimedVia = $claimedVia;
        return $this;
    }
    
}
