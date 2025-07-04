<?php

namespace App\Entity;

use App\Enum\UserEmailStatus;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users', uniqueConstraints: [
    new ORM\UniqueConstraint(name: 'UNIQUE_EMAIL', columns: ['email']),
    new ORM\UniqueConstraint(name: 'UNIQUE_HANDLE', columns: ['handle']),
])]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    //region Properties
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 50)]
    private ?string $firstName = null;

    #[ORM\Column(type: 'string', length: 100)]
    private ?string $lastName = null;

    #[ORM\Column(type: 'string', length: 512, nullable: true)]
    private ?string $avatarUrl = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $localAvatarPath = null;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'string', length: 19, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(type: 'string', length: 255, nullable: true)]
    private ?string $password = null;

    #[ORM\Column(type: 'json')]
    private array $roles = [];

    #[ORM\Column(type: 'string', enumType: UserEmailStatus::class, options: ['default' => UserEmailStatus::UNCONFIRMED])]
    private UserEmailStatus $emailStatus = UserEmailStatus::UNCONFIRMED;

    #[ORM\Column(type: 'string', length: 20, unique: true)]
    private ?string $handle = null;

    #[ORM\Column(type: 'boolean', options: ['default' => 0])]
    private bool $newsletterSubscription = false;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $createdAt = null;

    #[ORM\Column(type: 'datetime')]
    private ?\DateTimeInterface $modifiedAt = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserGoogleAccount::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private ?UserGoogleAccount $googleAccount = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserAuthenticationMethod::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $authenticationMethods;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: ExternalId::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $externalIds;
    //endregion

    public function __construct()
    {
        $this->externalIds = new ArrayCollection();
        $this->authenticationMethods = new ArrayCollection();
        $this->addRole(UserRole::USER);
    }

    //region Lifecycle Callbacks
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
    //endregion

    //region Getters and Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): self
    {
        $this->firstName = ucwords(strtolower($firstName));
        return $this;
    }

    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): self
    {
        $this->lastName = ucwords(strtolower($lastName));
        return $this;
    }
    
    public function getAvatarUrl(): ?string
    {
        return $this->avatarUrl;
    }

    public function setAvatarUrl(?string $avatarUrl): static
    {
        $this->avatarUrl = $avatarUrl;
        if ($avatarUrl !== null) {
            $this->localAvatarPath = null;
        }
        return $this;
    }

    public function getLocalAvatarPath(): ?string
    {
        return $this->localAvatarPath;
    }

    public function setLocalAvatarPath(?string $localAvatarPath): static
    {
        $this->localAvatarPath = $localAvatarPath;
        if ($localAvatarPath !== null) {
            $this->avatarUrl = null;
        }
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPhone(): ?string
    {
        return $this->phone;
    }

    public function setPhone(?string $phone): self
    {
        $this->phone = $phone ? preg_replace('/\D/', '', $phone) : null;
        return $this;
    }

    public function getPassword(): ?string
    {
        return $this->password;
    }

    public function setPassword(?string $password): self
    {
        $this->password = $password;
        return $this;
    }

    public function getEmailStatus(): UserEmailStatus
    {
        return $this->emailStatus;
    }

    public function setEmailStatus(UserEmailStatus $emailStatus): self
    {
        $this->emailStatus = $emailStatus;
        return $this;
    }

    public function getHandle(): ?string
    {
        return $this->handle;
    }

    public function setHandle(string $handle): self
    {
        $this->handle = $handle;
        return $this;
    }

    public function isNewsletterSubscription(): bool
    {
        return $this->newsletterSubscription;
    }

    public function setNewsletterSubscription(bool $newsletterSubscription): self
    {
        $this->newsletterSubscription = $newsletterSubscription;
        return $this;
    }

    public function getCreatedAt(): ?\DateTimeInterface
    {
        return $this->createdAt;
    }

    public function getModifiedAt(): ?\DateTimeInterface
    {
        return $this->modifiedAt;
    }
    //endregion

    //region Collection Management Methods
    /**
     * @return Collection<int, UserAuthenticationMethod>
     */
    public function getAuthenticationMethods(): Collection
    {
        return $this->authenticationMethods;
    }

    public function addAuthenticationMethod(UserAuthenticationMethod $authenticationMethod): self
    {
        if (!$this->authenticationMethods->contains($authenticationMethod)) {
            $this->authenticationMethods->add($authenticationMethod);
            $authenticationMethod->setUser($this);
        }
        return $this;
    }

    public function removeAuthenticationMethod(UserAuthenticationMethod $authenticationMethod): self
    {
        if ($this->authenticationMethods->removeElement($authenticationMethod)) {
            if ($authenticationMethod->getUser() === $this) {
                $authenticationMethod->setUser(null);
            }
        }
        return $this;
    }

    /**
     * @return Collection<int, ExternalId>
     */
    public function getExternalIds(): Collection
    {
        return $this->externalIds;
    }

    public function addExternalId(ExternalId $externalId): self
    {
        if (!$this->externalIds->contains($externalId)) {
            $this->externalIds->add($externalId);
            $externalId->setUser($this);
        }
        return $this;
    }

    public function removeExternalId(ExternalId $externalId): self
    {
        if ($this->externalIds->removeElement($externalId)) {
            if ($externalId->getUser() === $this) {
                $externalId->setUser(null);
            }
        }
        return $this;
    }

    public function getGoogleAccount(): ?UserGoogleAccount
    {
        return $this->googleAccount;
    }

    public function setGoogleAccount(?UserGoogleAccount $googleAccount): void
    {
        $this->googleAccount = $googleAccount;
    }
    //endregion

    //region Business Logic / Helper Methods
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    /**
     * Retorna o avatar a ser exibido, dando prioridade ao local.
     * O valor de retorno pode ser um URL completo ou um caminho de asset.
     */
    public function getDisplayAvatar(): ?string
    {
        // Para usar o caminho de um asset, você pode precisar de um prefixo.
        // Ex: '/uploads/avatars/' . $this->localAvatarPath
        // Este prefixo pode ser configurado em config/services.yaml e injetado onde necessário.
        return $this->localAvatarPath ?? $this->avatarUrl;
    }
    
    /**
     * Procura por um ID externo de um provedor específico.
     */
    public function findExternalId(string $provider): ?ExternalId
    {
        foreach ($this->externalIds as $externalId) {
            if ($externalId->getProvider() === $provider) {
                return $externalId;
            }
        }
        return null;
    }

    public function hasNativeAuth(): bool
    {
        foreach ($this->authenticationMethods as $authMethod) {
            if ($authMethod->getMethod() === \App\Enum\UserAuthenticationMethodType::NATIVE) {
                return !empty($this->password);
            }
        }
        return false;
    }
    //endregion

    //region Security Interface Methods
    public function getRoles(): array
    {
        $roles = $this->roles;
        // GARANTE que todo usuário tenha no mínimo ROLE_USER
        $roles[] = 'ROLE_USER';
        return array_unique($roles);
    }

    public function setRoles(array $roles): self
    {
        $this->roles = [];
        foreach ($roles as $role) {
            $this->addRole($role);
        }
        return $this;
    }

    public function addRole(UserRole|string|null $role): self
    {
        if ($role === null) {
            return $this;
        }

        $roleValue = $role instanceof UserRole ? $role->value : $role;

        if (!in_array($roleValue, $this->roles, true)) {
            $this->roles[] = $roleValue;
        }
        return $this;
    }

    public function removeRole(string $role): self
    {
        if (false !== $key = array_search($role, $this->roles, true)) {
            unset($this->roles[$key]);
            $this->roles = array_values($this->roles);
        }
        return $this;
    }
    
    public function eraseCredentials(): void
    {
        // Se você armazenar dados temporários sensíveis no usuário, apague-os aqui
    }

    /**
     * @deprecated since Symfony 5.3, use getUserIdentifier instead
     */
    public function getUsername(): string
    {
        return (string) $this->email;
    }

    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }
    //endregion
}