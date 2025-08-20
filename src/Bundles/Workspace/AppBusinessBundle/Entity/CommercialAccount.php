<?php
namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Enum\LogoType;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Enum\CategorySubcategoryMap;
use App\Bundles\Workspace\Enum\CategoryType;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommercialAccountRepository::class)]
#[ORM\Table(name: 'commercial__accounts')]
#[ORM\HasLifecycleCallbacks]
#[ORM\UniqueConstraint(name: 'UNIQUE_HANDLE', columns: ['handle'])]
class CommercialAccount implements WorkspaceProfileInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name:'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private User $user;

    /**
     * Caminho da imagem de perfil.
     * 
     * @var null|string
     */
    #[ORM\Column(type: 'string', name: 'logoPath', length: 255, nullable: true)]
    private ?string $logoPath = null;

    #[ORM\Column(type: Types::STRING, enumType: LogoType::class, name: 'logoType', length: 10, options: ['default' => LogoType::SQUARE])]
    private LogoType $type = LogoType::SQUARE;

    /**
     * Handle do perfil.
     * 
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'handle', length: 20)]
    private string $handle;

    /**
     * Nome do perfil.
     * 
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'name', length: 120)]
    #[Assert\Length(max: 120, maxMessage: 'Name must be at most {{ limit }} characters long')]
    private string $name;

    /**
     * Slogan do negócio.
     * 
     * @var string
     */
    #[ORM\Column(type: 'string', name: 'slogan', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Slogan must be at most {{ limit }} characters long')]
    private ?string $slogan = null;

    /**
     * Categoria do perfil.
     * 
     * @var CategoryType
     */
    #[ORM\Column(type: 'string', name: 'category', enumType: CategoryType::class, length: 100)]
    private CategoryType $category;

    /**
     * Subcategoria do perfil.
     * 
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'subcategory', length: 100, nullable: true)]
    #[Assert\Length(max: 100, maxMessage: 'Subcategory must be at most {{ limit }} characters long')]
    private ?string $subcategory = null;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'datetime', name: 'modifiedAt')]
    private \DateTimeInterface $modifiedAt;

    // Relacionar com a entidade de Contato
    #[ORM\OneToOne(targetEntity: CommercialContact::class, mappedBy: 'commercialAccount', cascade: ['persist'], orphanRemoval: true)]
    private ?CommercialContact $contact = null;

    #[ORM\OneToOne(targetEntity: CommercialWeekdayHour::class, mappedBy: 'commercialAccount', cascade: ['persist'], orphanRemoval: true)]
    private ?CommercialWeekdayHour $weekdayHour = null;

    /**
     * Obter as configurações do perfil.
     */
    #[ORM\OneToOne(targetEntity: CommercialSettings::class, mappedBy: 'commercialAccount', cascade: ['persist'], orphanRemoval: true)]
    private ?CommercialSettings $settings = null;

    #[ORM\OneToMany(targetEntity: CommercialAddress::class, mappedBy: 'commercialAccount', cascade: ['persist'], orphanRemoval: true)]
    private Collection $addresses;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->addresses = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->modifiedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTime();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * Obtém o handle do perfil.
     * 
     * @param bool $at Se deve retornar com o @.
     * @return string
     */
    public function getHandle(bool $at = false): string
    {
        if ($at) {
            return '@' . $this->handle;
        }
        return $this->handle;
    }

    /**
     * Define o handle do perfil.
     * @param string $handle
     * @return self
     */
    public function setHandle(string $handle): self
    {
        $this->handle = $handle;
        return $this;
    }

    /**
     * Obtém o nome do perfil.
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Define o nome do perfil.
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * Obtém o slogan do negócio.
     * @return string|null
     */
    public function getSlogan(): ?string
    {
        return $this->slogan;
    }

    /**
     * Define o slogan do negócio.
     * @param string|null $slogan
     * @return self
     */
    public function setSlogan(?string $slogan): self
    {
        $this->slogan = $slogan;
        return $this;
    }

    /**
     * Obtém a categoria do perfil.
     * @return CategoryType
     */
    public function getCategory(): CategoryType
    {
        return $this->category;
    }

    /**
     * Obtém o rótulo da categoria do perfil.
     * @return string
     */
    public function getCategoryLabel(): string
    {
        return $this->category->getLabel();
    }

    /**
     * Define a categoria do perfil.
     * @param string|CategoryType $category
     * @return self
     */
    public function setCategory(string|CategoryType $category): self
    {
        if (is_string($category)) {
            $category = CategoryType::fromSlug($category);
        }

        if (!$category instanceof CategoryType) {
            throw new \InvalidArgumentException('Invalid category type');
        }

        $this->category = $category;
        return $this;
    }

    /**
     * Obtém a subcategoria do perfil.
     * @return string|null
     */
    public function getSubcategory(): ?string
    {
        return $this->subcategory;
    }


    /**
     * Define a subcategoria do perfil.
     * @param string|null $subcategory
     * @return self
     */
    public function setSubcategory(?string $subcategory): self
    {
        $this->subcategory = $subcategory;
        return $this;
    }

    /**
     * Obtém o nome da subcategoria do perfil.
     * @return string|null
     */
    public function getSubcategoryLabel(): ?string
    {
        if ($this->subcategory === null) {
            return null;
        }

        $category = CategorySubcategoryMap::getSubcategoryEnumByValue(
            $this->category,
            $this->subcategory
        );

        return $category->getLabel();
    }

    /**
     * Obtém o usuário do perfil.
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * Define o usuário do perfil.
     * @param User $user
     * @return self
     */
    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Obtém a data de criação.
     * @return \DateTimeInterface
     */
    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    /**
     * Obtém a data de modificação.
     * @return \DateTimeInterface
     */
    public function getModifiedAt(): \DateTimeInterface
    {
        return $this->modifiedAt;
    }

    public function setLogoPath(?string $path): static
    {
        $this->logoPath = $path;
        return $this;
    }

    public function getLogoPath(): ?string
    {
        return $this->logoPath;
    }

    public function setLogoType(string|LogoType $type): static
    {
        if (is_string($type)) {
            $type = LogoType::from($type);
        }

        $this->type = $type;

        return $this;
    }

    public function getLogoType(): LogoType
    {
        return $this->type;
    }

    /**
     * Retorna a logo a ser exibido.
     */
    public function getDisplayLogo(): ?string
    {
        return $this->logoPath ? '/uploads/' . $this->logoPath : $this->logoPath;
    }
    
    /**
     * Obtém o contato do perfil.
     * @return CommercialContact|null
     */
    public function getContact(): ?CommercialContact
    {
        return $this->contact;
    }

    /**
     * Define o contato do perfil.
     * @param CommercialContact|null $contact
     * @return self
     */
    public function setContact(?CommercialContact $contact): self
    {
        // Garante a relação bidirecional
        if ($contact && $contact->getCommercialAccount() !== $this) {
            $contact->setCommercialAccount($this);
        }
        $this->contact = $contact;
        return $this;
    }

    /**
     * Obtém o horário de funcionamento do perfil.
     * @return CommercialWeekdayHour|null
     */
    public function getWeekdayHour(): ?CommercialWeekdayHour
    {
        return $this->weekdayHour;
    }

    /**
     * Define o horário de funcionamento do perfil.
     * @param CommercialWeekdayHour|null $weekdayHour
     * @return self
     */
    public function setWeekdayHour(?CommercialWeekdayHour $weekdayHour): self
    {
        // Garante a relação bidirecional
        if ($weekdayHour && $weekdayHour->getCommercialAccount() !== $this) {
            $weekdayHour->setCommercialAccount($this);
        }
        $this->weekdayHour = $weekdayHour;
        return $this;
    }

    /**
     * Recupera as configurações do perfil.
     * @return CommercialSettings|null
     */
    public function getSettings(): ?CommercialSettings
    {
        return $this->settings;
    }

    /**
     * Define as configurações do perfil.
     * @param CommercialAccountSettings|null $settings
     * @return self
     */
    public function setSettings(?CommercialSettings $settings): self
    {
        // Garante a relação bidirecional
        if ($settings && $settings->getProfile() !== $this) {
            $settings->setProfile($this);
        }
        $this->settings = $settings;
        return $this;
    }

    /**
     * Obtém os endereços do perfil, ordenados pelo endereço principal primeiro.
     * @return Collection
     */
    public function getAddresses(): Collection
    {
        // Converte a coleção para um array
        $addressesArray = $this->addresses->toArray();

        // Ordena o array pelo campo isMainAddress (endereço principal primeiro)
        uasort($addressesArray, function (CommercialAddress $a, CommercialAddress $b) {
            // Se $a for o endereço principal, ele vem antes de $b
            if ($a->isMainAddress() && !$b->isMainAddress()) {
                return -1;
            }
            // Se $b for o endereço principal, ele vem antes de $a
            if (!$a->isMainAddress() && $b->isMainAddress()) {
                return 1;
            }
            // Se ambos forem principais ou não principais, mantém a ordem original
            return 0;
        });

        // Retorna uma nova coleção com os endereços ordenados
        return new ArrayCollection($addressesArray);
    }

    /**
     * Obtém o endereço principal do perfil.
     * @return CommercialAddress|null
     */
    public function getMainAddress(): ?CommercialAddress
    {
        if ($this->addresses->isEmpty()) {
            return null;
        }
        
        foreach ($this->addresses as $address) {
            if ($address->isMainAddress()) {
                return $address;
            }
        }
        return null;
    }


    /**
     * Adiciona um endereço ao perfil.
     * @param CommercialAddress $address
     * @return self
     */
    public function addAddress(CommercialAddress $address): self
    {
        if (!$this->addresses->contains($address)) {
            $this->addresses->add($address);
            $address->setCommercialAccount($this);
        }
        return $this;
    }

    /**
     * Conta os endereços do perfil.
     * 
     * @return int
     */
    public function countAddresses(): int
    {
        return $this->addresses->count();
    }

    /**
     * Verifica se é possível adicionar mais endereços.
     * 
     * @return bool
     */
    public function canAddMoreAddresses(): bool
    {
        return $this->countAddresses() < CommercialAddress::MAX_ADDRESSES;
    }
}