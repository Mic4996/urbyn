<?php

namespace App\Entity;

use App\Repository\UserNotificationRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserNotificationRepository::class)]
#[ORM\Table(name: 'user__notifications')]
class UserNotification
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    /**
     * O usuário que receberá a notificação.
     *
     * @var User
     */
    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'notifications')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /**
     * O título da notificação.
     * Ex: 'Nova mensagem', 'Ticket fechado', 'Seu pagamento foi aprovado'.
     *
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'title', length: 255)]
    private string $title;

    /**
     * O conteúdo completo da notificação.
     *
     * @var string
     */
    #[ORM\Column(type: Types::TEXT, name: 'content')]
    private string $content;

    /**
     * O tipo da notificação, usado para estilizar ou filtrar no frontend.
     * Ex: 'chat_reply', 'ticket_closed', 'system_alert'.
     *
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'type', length: 50)]
    private string $type;

    /**
     * O nome da rota do Symfony para onde a notificação deve redirecionar.
     * Ex: 'app_panel.support.view'. Pode ser nulo se não houver um link.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'route_path', length: 255, nullable: true)]
    private ?string $routePath = null;

    /**
     * Parâmetros da rota em formato JSON.
     * Ex: ['id' => 123]. Pode ser nulo.
     *
     * @var string|null
     */
    #[ORM\Column(type: 'json', name: 'route_params', nullable: true)]
    private ?array $routeParams = null;

    /**
     * Indica se a notificação já foi lida pelo usuário.
     *
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'is_read', options: ['default' => false])]
    private bool $isRead = false;

    /**
     * A data e hora em que a notificação foi criada.
     *
     * @var \DateTimeImmutable
     */
    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    public function setContent(string $content): self
    {
        $this->content = $content;
        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    public function getRoutePath(): ?string
    {
        return $this->routePath;
    }

    public function setRoutePath(?string $routePath): self
    {
        $this->routePath = $routePath;
        return $this;
    }

    public function getRouteParams(): ?array
    {
        return $this->routeParams;
    }

    public function setRouteParams(?array $routeParams): self
    {
        $this->routeParams = $routeParams;
        return $this;
    }

    public function isRead(): bool
    {
        return $this->isRead;
    }

    public function setIsRead(bool $isRead): self
    {
        $this->isRead = $isRead;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }
}
