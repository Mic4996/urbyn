<?php
// src/Entity/UserAuthenticationMethod.php
namespace App\Entity;

use App\Enum\UserAuthenticationMethodType;
use App\Repository\UserAuthenticationMethodRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserAuthenticationMethodRepository::class)]
#[ORM\Table(name: 'user__authentication_methods')]
class UserAuthenticationMethod
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'authenticationMethods')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    /**
     * O tipo de método de autenticação usado.
     */
    #[ORM\Column(enumType: UserAuthenticationMethodType::class)]
    private ?UserAuthenticationMethodType $method = null; // Nome simplificado

    public function __construct(User $user, UserAuthenticationMethodType $method)
    {
        $this->user = $user;
        $this->method = $method;
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): ?User { return $this->user; }
    public function setUser(?User $user): self { $this->user = $user; return $this; }
    public function getMethod(): ?UserAuthenticationMethodType { return $this->method; }
    public function setMethod(UserAuthenticationMethodType $method): self { $this->method = $method; return $this; }
}