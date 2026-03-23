<?php

namespace App\Entity;

use App\Bundles\Core\Enum\Platform\Messaging\WhatsAppStatus;
use App\Enum\UserEmailStatus;
use App\Enum\UserRole;
use App\Repository\UserRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;
use Symfony\Component\Security\Core\User\UserInterface;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
#[ORM\UniqueConstraint(name: 'UNIQUE_EMAIL', columns: ['email'])]
#[ORM\UniqueConstraint(name: 'UNIQUE_HANDLE', columns: ['handle'])]
#[ORM\HasLifecycleCallbacks]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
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

    #[ORM\Column(type: 'string', length: 11, nullable: true)]
    private ?string $phone = null;

    #[ORM\Column(type: 'string', length: 20, enumType: WhatsAppStatus::class, options: ['default' => WhatsAppStatus::PENDING])]
    private WhatsAppStatus $phoneStatus = WhatsAppStatus::PENDING;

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

    #[ORM\OneToOne(
        mappedBy: 'user', 
        targetEntity: Subscription::class, 
        cascade: ['persist', 'remove'],
        fetch: 'EAGER'
    )]
    private ?Subscription $subscription = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserPreference::class, cascade: ['persist', 'remove'])]
    private ?UserPreference $preference = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserIdentification::class, cascade: ['persist', 'remove'])]
    private ?UserIdentification $identification = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserAddress::class, cascade: ['persist', 'remove'])]
    private ?UserAddress $address = null;

    #[ORM\OneToOne(mappedBy: 'user', targetEntity: UserGoogleAccount::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private ?UserGoogleAccount $googleAccount = null;

    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserAuthenticationMethod::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $authenticationMethods;

    #[ORM\OneToMany(
        mappedBy: 'user', 
        targetEntity: ExternalId::class, 
        cascade: ['persist', 'remove'], 
        orphanRemoval: true,
        fetch: 'EXTRA_LAZY'
    )]
    private Collection $externalIds;

    /**
     * Mudanças de e-mail do usuário.
     * 
     * @var Collection<UserEmailChange>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserEmailChange::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $emailChanges;

    /**
     * @var Collection<int, UserNotification>
     */
    #[ORM\OneToMany(mappedBy: 'user', targetEntity: UserNotification::class, cascade: ['remove'])]
    private Collection $notifications;
    //endregion

    public function __construct()
    {
        $this->externalIds = new ArrayCollection();
        $this->authenticationMethods = new ArrayCollection();
        $this->emailChanges = new ArrayCollection();
        $this->notifications = new ArrayCollection();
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

    public function setPhone(string $phone): self
    {
        $this->phone = $phone;
        return $this;
    }

    public function getPhoneStatus(): WhatsAppStatus
    {
        return $this->phoneStatus;
    }

    public function setPhoneStatus(WhatsAppStatus $phoneStatus): static
    {
        $this->phoneStatus = $phoneStatus;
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

    private function getExternalIdByProvider(string $provider): ?ExternalId
    {
        $filtered = $this->externalIds->filter(fn(ExternalId $id) => $id->getProvider() === $provider);
        return $filtered->first() ?: null;
    }

    public function getStripeExternalId(): ?ExternalId 
    {
        return $this->getExternalIdByProvider(ExternalId::PROVIDER_STRIPE_CUSTOMER_ID);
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

    public function getPreference(): UserPreference
    {
        return $this->preference ?? new UserPreference();
    }

    public function setPreference(?UserPreference $preference): self
    {
        if ($preference && $preference->getUser() !== $this) {
            $preference->setUser($this);
        }

        $this->preference = $preference;
        return $this;
    }

    public function getIdentification(): ?UserIdentification
    {
        return $this->identification;
    }

    public function setIdentification(?UserIdentification $identification): self
    {
        if ($identification && $identification->getUser() !== $this) {
            $identification->setUser($this);
        }

        $this->identification = $identification;
        return $this;
    }
    
    public function getAddress(): ?UserAddress
    {
        return $this->address;
    }

    public function setAddress(?UserAddress $address): self
    {
        if ($address && $address->getUser() !== $this) {
            $address->setUser($this);
        }

        $this->address = $address;
        return $this;
    }

    /**
     * Obtem as mudanças de e-mail do usuário.
     * 
     * @return Collection<UserEmailChange>
     */
    public function getEmailChanges(): Collection
    {
        return $this->emailChanges;
    }

    /**
     * Adiciona uma mudança de e-mail ao usuário.
     * 
     * @param UserEmailChange $emailChange Mudança de e-mail a ser adicionada.
     * @return self
     */
    public function addEmailChange(UserEmailChange $emailChange): self
    {
        if (!$this->emailChanges->contains($emailChange)) {
            $this->emailChanges[] = $emailChange;
            $emailChange->setUser($this);
        }

        return $this;
    }
    /**
     * Remove um registro de alteração de e-mail da coleção do usuário.
     *
     * @param UserEmailChange $emailChange O objeto de alteração a ser removido.
     * @return $this
     */
    public function removeEmailChange(UserEmailChange $emailChange): static
    {
        // Verifica se a coleção contém o objeto a ser removido
        if ($this->emailChanges->contains($emailChange)) {
            // Remove o elemento da coleção
            $this->emailChanges->removeElement($emailChange);
            
            // Garante que o lado "dono" da relação seja definido como nulo
            // Isso é crucial se você tiver `orphanRemoval=true` na sua relação OneToMany
            if ($emailChange->getUser() === $this) {
                $emailChange->setUser(null);
            }
        }

        return $this;
    }
    
    /**
     * Obtem a mudança de e-mail pendente do usuário.
     * 
     * @return UserEmailChange|null
     */
    public function getPendingEmailChange(): ?UserEmailChange
    {
        if ($this->emailStatus !== UserEmailStatus::UNCONFIRMED_NEW_ADDRESS) {
            return null;
        }

        if ($this->emailChanges->isEmpty()) {
            return null;
        }

        /** @var UserEmailChange $emailChange */
        foreach ($this->emailChanges as $emailChange) {
            if ($emailChange->getOldEmail() === $this->email && $emailChange->getConfirmedOldEmailAt() === null) {
                return $emailChange;
            }
        }

        return null;
    }

    /**
     * Obtem a assinatura do usuário.
     * 
     * @return Subscription|null
     */
    public function getSubscription(): ?Subscription
    {
        return $this->subscription;
    }

    /**
     * Define a assinatura do usuário.
     * 
     * @param Subscription $subscription Assinatura do usuário.
     * @return self
     */
    public function setSubscription(Subscription $subscription): self
    {
        // Definir o lado inverso da relação
        if ($subscription && $subscription->getUser() !== $this) {
            $subscription->setUser($this);
        }

        $this->subscription = $subscription;
        return $this;
    }

    /**
     * Obtém uma coleção de todas as notificações do usuário.
     * @return Collection<int, UserNotification>
     */
    public function getNotifications(): Collection
    {
        return $this->notifications;
    }

    /**
     * Adiciona uma notificação à coleção do usuário.
     * @param UserNotification $notification
     * @return self
     */
    public function addNotification(UserNotification $notification): self
    {
        if (!$this->notifications->contains($notification)) {
            $this->notifications->add($notification);
            $notification->setUser($this);
        }
        return $this;
    }

    /**
     * Remove uma notificação da coleção do usuário.
     * @param UserNotification $notification
     * @return self
     */
    /* public function removeNotification(UserNotification $notification): self
    {
        if ($this->notifications->removeElement($notification)) {
            // set the owning side to null (unless already changed)
            if ($notification->getUser() === $this) {
                $notification->setUser(null);
            }
        }
        return $this;
    } */

    public function hasUnreadNotifications(): bool
    {
        foreach ($this->notifications as $notification) {
            if (!$notification->isRead()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Recupera as notificações não lidas.
     *
     * @return Collection<int, UserNotification>
     */
    public function getUnreadNotifications(): Collection
    {
        return $this->notifications->filter(fn (UserNotification $notification) => !$notification->isRead());
    }
    //endregion

    //region Business Logic / Helper Methods
    public function getFullName(): string
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    /**
     * Retorna o avatar a ser exibido.
     * Pode ser um caminho de asset local (ex: 'uploads/...') ou uma URL completa.
     */
    public function getDisplayAvatar(): ?string
    {
        // CORREÇÃO: Adicionamos a barra para formar um caminho válido como 'uploads/...'
        return $this->localAvatarPath ? 'uploads/' . $this->localAvatarPath : $this->avatarUrl;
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

    public function isEmailConfirmed(): bool {
        return $this->emailStatus === UserEmailStatus::CONFIRMED;
    }
    public function isEmailUnconfirmed(): bool {
        return $this->emailStatus === UserEmailStatus::UNCONFIRMED;
    }
    public function isEmailUnconfirmedNewAddress(): bool {
        return $this->emailStatus === UserEmailStatus::UNCONFIRMED_NEW_ADDRESS;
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

    /**
     * Verifica se o usuário possui uma role específica.
     */
    public function hasRole(string $role): bool
    {
        return in_array($role, $this->getRoles(), true);
    }
    
    #[\Deprecated(reason: 'Since Symfony 7.3, consider moving logic to __serialize() if needed.')] // Adicionado razão para clareza
    public function eraseCredentials(): void
    {
        // Seu método já está vazio, o que é o comportamento esperado se a lógica de limpeza for movida ou não for necessária.
    }

    #[\Deprecated(reason: 'Since Symfony 5.3, use getUserIdentifier() instead.')] // Adicionado razão para clareza
    public function getUsername(): string
    {
        return (string) $this->email;
    }

    /**
     * @see UserInterface
     */
    public function getUserIdentifier(): string
    {
        return (string) $this->email;
    }
    //endregion
}