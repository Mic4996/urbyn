<?php

namespace App\Bundles\SupportBundle\Entity;

use App\Bundles\SupportBundle\Repository\SupportMessageRepository;
use App\Entity\User;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SupportMessageRepository::class)]
#[ORM\Table(name: 'bundle_support__support_messages')]
#[ORM\HasLifecycleCallbacks]
class SupportMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    /**
     * A mensagem pertence a um ticket. Esta é a relação principal.
     * Se um ticket for deletado, todas as suas mensagens serão deletadas em cascata.
     */
    #[ORM\ManyToOne(inversedBy: 'messages')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?SupportTicket $ticket = null;

    /**
     * O autor da mensagem (pode ser o cliente ou um membro do suporte).
     * Se o usuário for deletado, mantemos a mensagem, mas o autor se torna NULO
     * para não perder o histórico da conversa.
     */
    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    private ?User $author = null;

    /**
     * Usamos 'text' para permitir mensagens longas.
     */
    #[ORM\Column(type: Types::TEXT)]
    private ?string $content = null;

    #[ORM\Column(type: 'integer', name: 'telegramMessageId', nullable: true)]
    private ?int $telegramMessageId = null;

    #[ORM\Column]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(type: 'boolean', name: 'isContentEdited', options: ['default' => 0])]
    private bool $isContentEdited = false;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTicket(): ?SupportTicket
    {
        return $this->ticket;
    }

    public function setTicket(?SupportTicket $ticket): static
    {
        $this->ticket = $ticket;

        return $this;
    }

    public function getAuthor(): ?User
    {
        return $this->author;
    }

    public function setAuthor(?User $author): static
    {
        $this->author = $author;

        return $this;
    }

    public function getContent(): ?string
    {
        return $this->content;
    }

    public function setContent(string $content): static
    {
        $this->content = $content;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setTelegramMessageId(?int $telegramMessageId): static
    {
        $this->telegramMessageId = $telegramMessageId;
        
        return $this;
    }
    public function getTelegramMessageId(): ?int
    {
        return $this->telegramMessageId;
    }

    public function setIsContentEdited(bool $isContentEdited): static
    {
        $this->isContentEdited = $isContentEdited;
        
        return $this;
    }
    public function getIsContentEdited(): ?bool
    {
        return $this->isContentEdited;
    }
}