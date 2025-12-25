<?php

declare(strict_types=1);

namespace App\Bundles\CoreBundle\Entity;

use App\Bundles\CoreBundle\Repository\NotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: NotificationRepository::class)]
#[ORM\Table(name: 'core__notifications')]
#[ORM\HasLifecycleCallbacks]
class Notification
{
    // Constantes de Tipo (Identidade Visual Urbyn)
    public const TYPE_INFO = 'info';       // Azul/Indigo
    public const TYPE_SUCCESS = 'success'; // Verde
    public const TYPE_WARNING = 'warning'; // Laranja/Amarelo
    public const TYPE_ERROR = 'error';     // Vermelho

    // Constantes de Alvo (Owner)
    public const OWNER_WORKSPACE = 'workspace';
    public const OWNER_USER = 'user';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $title;

    #[ORM\Column(type: Types::TEXT)]
    private string $message;

    #[ORM\Column(length: 20)]
    private string $type = self::TYPE_INFO;

    /**
     * Define se a notificação pertence a um 'workspace' ou a um 'user'
     */
    #[ORM\Column(length: 30)]
    private string $ownerType;

    /**
     * O ID correspondente ao ownerType (WorkspaceProfile ID ou User ID)
     */
    #[ORM\Column]
    private int $ownerId;

    /**
     * URL para redirecionar o usuário ao clicar na notificação
     */
    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $link = null;

    #[ORM\Column]
    private bool $isRead = false;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $readAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    #[ORM\PrePersist]
    public function setInitialCreatedAt(): void
    {
        if (!isset($this->createdAt)) {
            $this->createdAt = new \DateTimeImmutable();
        }
    }

    // --- Getters e Setters ---

    public function getId(): ?int { return $this->id; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): self { $this->title = $title; return $this; }

    public function getMessage(): string { return $this->message; }
    public function setMessage(string $message): self { $this->message = $message; return $this; }

    public function getType(): string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }

    public function getOwnerType(): string { return $this->ownerType; }
    public function setOwnerType(string $ownerType): self { $this->ownerType = $ownerType; return $this; }

    public function getOwnerId(): int { return $this->ownerId; }
    public function setOwnerId(int $ownerId): self { $this->ownerId = $ownerId; return $this; }

    public function getLink(): ?string { return $this->link; }
    public function setLink(?string $link): self { $this->link = $link; return $this; }

    public function isRead(): bool { return $this->isRead; }
    public function setRead(bool $isRead): self 
    { 
        $this->isRead = $isRead; 
        if ($isRead) {
            $this->readAt = new \DateTimeImmutable();
        }
        return $this; 
    }

    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }

    public function getReadAt(): ?\DateTimeImmutable { return $this->readAt; }

    /**
     * Auxiliar para retornar o ícone Lucide baseado no tipo da notificação
     */
    public function getIconName(): string
    {
        return match ($this->type) {
            self::TYPE_SUCCESS => 'lucide:check-circle',
            self::TYPE_WARNING => 'lucide:alert-triangle',
            self::TYPE_ERROR   => 'lucide:x-circle',
            default            => 'lucide:info',
        };
    }
}