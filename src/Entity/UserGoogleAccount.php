<?php

namespace App\Entity;

use App\Entity\User;
use App\Repository\UserGoogleAccountRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserGoogleAccountRepository::class)]
#[ORM\Table(name: 'user__google_accounts',
    uniqueConstraints: [
        new ORM\UniqueConstraint(name: 'unique_google_id', columns: ['googleId'])
    ]
)]
class UserGoogleAccount
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'googleAccount')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'string', length: 255, name: 'googleId', unique: true)]
    private string $googleId;

    #[ORM\Column(type: 'string', length: 255, name: 'email')]
    private string $email;

    #[ORM\Column(type: 'string', length: 255, name: 'name')]
    private string $name;

    #[ORM\Column(type: 'string', length: 255, name: 'pictureUrl', nullable: true)]
    private ?string $pictureUrl = null;

    /**
     * Token de atualização do Google.
     * 
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'googleRefreshToken', length: 255, nullable: true)]
    private ?string $googleRefreshToken = null;

    #[ORM\Column(type: 'datetime_immutable')]
    private \DateTimeImmutable $linkedAt;

    public function __construct(User $user, string $googleId)
    {
        $this->user = $user;
        $this->googleId = $googleId;
        $this->linkedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getGoogleId(): string
    {
        return $this->googleId;
    }

    public function setGoogleId(string $googleId): self
    {
        $this->googleId = $googleId;
        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getPictureUrl(): ?string
    {
        return $this->pictureUrl;
    }

    public function setPictureUrl(?string $pictureUrl): self
    {
        $this->pictureUrl = $pictureUrl;
        return $this;
    }

    public function getLinkedAt(): \DateTimeImmutable
    {
        return $this->linkedAt;
    }

    /**
     * Obtem o refresh token do Google.
     * 
     * @return string|null
     * @see UserInterface
     */
    public function getGoogleRefreshToken(): ?string
    {
        return $this->googleRefreshToken;
    }

    /**
     * Define o refresh token do Google.
     * 
     * @param string|null $googleRefreshToken Token de atualização do Google.
     * @return self
     * 
     * @see UserInterface
     */
    public function setGoogleRefreshToken(?string $googleRefreshToken): self
    {
        $this->googleRefreshToken = $googleRefreshToken;

        return $this;
    }
}
