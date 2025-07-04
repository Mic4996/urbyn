<?php
namespace App\Entity;

use App\Repository\UserRememberTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserRememberTokenRepository::class)]
#[ORM\Table(name: 'user__remember_tokens',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'unique_token', columns: ['token'])
    ]
)]
class UserRememberToken
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', name: "token", unique: true)]
    private string $token;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'datetime', name: 'expiresAt')]
    private \DateTimeInterface $expiresAt;

    public function __construct(string $token, User $user, \DateTimeInterface $expiresAt)
    {
        $this->token = $token;
        $this->user = $user;
        $this->createdAt = new \DateTime();
        $this->expiresAt = $expiresAt;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getToken(): string
    {
        return $this->token;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getExpiresAt(): \DateTimeInterface
    {
        return $this->expiresAt;
    }
}
