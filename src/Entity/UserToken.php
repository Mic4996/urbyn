<?php
namespace App\Entity;

use App\Enum\TokenPurpose;
use App\Repository\UserTokenRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserTokenRepository::class)]
#[ORM\Table(name: 'user__tokens',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'unique_token', columns: ['token'])
    ]
)]
class UserToken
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

    #[ORM\Column(enumType: TokenPurpose::class)]
    private ?TokenPurpose $purpose = null;

    public function __construct(string $token, User $user, \DateTimeImmutable $expiresAt, TokenPurpose $purpose)
    {
        $this->token = $token;
        $this->user = $user;
        $this->expiresAt = $expiresAt;
        $this->purpose = $purpose;
        $this->createdAt = new \DateTimeImmutable();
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

    public function getPurpose(): ?TokenPurpose { return $this->purpose; }
}
