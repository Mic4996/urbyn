<?php

namespace App\Entity;

use App\Enum\FavoriteTargetType;
use App\Repository\UserFavoriteRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserFavoriteRepository::class)]
#[ORM\Table(name: 'user__favorites')]
// Índices para performance em filtros e unicidade
#[ORM\Index(columns: ['user_id', 'target_type'], name: 'idx_user_favorite_type')]
#[ORM\UniqueConstraint(name: 'uniq_user_favorite_item', columns: ['user_id', 'target_type', 'target_id'])]
class UserFavorite
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(type: 'string', length: 50, enumType: FavoriteTargetType::class)]
    private FavoriteTargetType $targetType;

    /**
     * ID do alvo. Usamos string para suportar tanto IDs numéricos quanto UUIDs
     */
    #[ORM\Column(length: 255)]
    private string $targetId;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    public function __construct(User $user, FavoriteTargetType $targetType, string $targetId)
    {
        $this->user = $user;
        $this->targetType = $targetType;
        $this->targetId = $targetId;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getTargetType(): FavoriteTargetType { return $this->targetType; }
    public function getTargetId(): string { return $this->targetId; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}