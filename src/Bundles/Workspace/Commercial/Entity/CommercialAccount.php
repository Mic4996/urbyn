<?php
namespace App\Bundles\Workspace\Commercial\Entity;

use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\Workspace\Commercial\Enum\LogoType;
use App\Bundles\Workspace\Commercial\Repository\CommercialAccountRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Workspace\CategorySubcategoryMap;
use App\Bundles\Core\Enum\Workspace\CategoryType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommercialAccountRepository::class)]
#[ORM\Table(name: 'commercial__accounts')]
#[ORM\HasLifecycleCallbacks]
class CommercialAccount extends WorkspaceProfile
{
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

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->modifiedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTime();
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

    // --- interface WorkspaceProfileInterface ---
    public function getType(): string
    {
        return PlanProfileType::COMMERCIAL->value;
    }

    public function getRoutePrefix(): string {
        return 'wpc';
    }
}