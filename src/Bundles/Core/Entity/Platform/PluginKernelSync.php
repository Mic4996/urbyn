<?php

namespace App\Bundles\Core\Entity\Platform;

use App\Bundles\Core\Repository\Platform\PluginKernelSyncRepository;
use App\Enum\ProfileType;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginKernelSyncRepository::class)]
#[ORM\Table(name: 'plugin__kernel_sync')]
#[ORM\HasLifecycleCallbacks]
class PluginKernelSync
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER, name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $description;

    #[ORM\Column(type: Types::STRING, length: 255, unique: true)]
    private string $identifier;

    #[ORM\Column(type: Types::INTEGER, options: ['default' => 0])]
    private int $unitAmount = 0;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: Types::JSON)]
    private array $features = [];

    #[ORM\Column(type: Types::STRING, length: 20, nullable: true, enumType: ProfileType::class)]
    private ProfileType $type;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $modifiedAt;

    // Callbacks do Doctrine
    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->modifiedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->modifiedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * @param string $name
     * @return self
     */
    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    /**
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * @param string $description
     * @return self
     */
    public function setDescription(string $description): self
    {
        $this->description = $description;
        return $this;
    }

    /**
     * @return string
     */
    public function getIdentifier(): string
    {
        return $this->identifier;
    }

    /**
     * @param string $identifier
     * @return self
     */
    public function setIdentifier(string $identifier): self
    {
        $this->identifier = $identifier;
        return $this;
    }

    /**
     * @return int
     */
    public function getUnitAmount(): int
    {
        return $this->unitAmount;
    }

    /**
     * @param int $unitAmount
     * @return self
     */
    public function setUnitAmount(int $unitAmount): self
    {
        $this->unitAmount = $unitAmount;
        return $this;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active; 
    }

    /**
     * @param bool $active
     * @return self
     */
    public function setActive(bool $active): self
    {
        $this->active = $active;
        return $this;
    }

    /**
     * @return array
     */
    public function getFeatures(): array
    {
        return $this->features;
    }

    /**
     * @param array $features
     * @return self
     */
    public function setFeatures(array $features): self
    {
        $this->features = $features;
        return $this;
    }

    /**
     * @return string
     */
    public function getType(): ProfileType
    {
        return $this->type;
    }

    /**
     * @param ProfileType $type
     * @return self
     */
    public function setType(ProfileType $type): self
    {
        $this->type = $type;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getModifiedAt(): \DateTimeImmutable
    {
        return $this->modifiedAt;
    }
}