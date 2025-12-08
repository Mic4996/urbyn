<?php

namespace App\Bundles\PluginsBundle\Entity;

use App\Bundles\PluginsBundle\Repository\PluginRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginRepository::class)]
#[ORM\Table(name: 'feature__plugins')]
class Plugin
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', name: 'name', length: 255)]
    private string $name;

    #[ORM\Column(type: 'string', name: 'description', length: 255)]
    private string $description;

    #[ORM\Column(type: 'string', name: 'identifier', length: 255, unique: true)]
    private string $identifier;

    /**
     * Valor unitário do preço em centavos (ex: R$ 10,00 = 1000).
     */
    #[ORM\Column(type: 'integer', name: 'unitAmount', options: ['default' => 0])]
    private int $unitAmount = 0;

    #[ORM\Column(type: 'boolean', name: 'isOverridden', options: ['default' => false])]
    private bool $isOverridden = false;

    #[ORM\Column(type: 'boolean', name: 'active', options: ['default' => true])]
    private bool $active = true;

    #[ORM\Column(type: 'boolean', name: 'archived', options: ['default' => false])]
    private bool $archived = false;

    #[ORM\Column(type: 'json', name: 'features')]
    private array $features = [];

    #[ORM\Column(type: 'string', name: 'type', length: 255)]
    private string $type;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'created')]
    private \DateTimeImmutable $created;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, name: 'updated')]
    private \DateTimeImmutable $updated;

    public function __construct() {
        $now = new \DateTimeImmutable();
        $this->created = $now;
        $this->updated = $now;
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
    public function isOverridden(): bool
    {
        return $this->isOverridden;
    }

    /**
     * @param bool $isOverridden
     * @return self
     */
    public function setIsOverridden(bool $isOverridden): self
    {
        $this->isOverridden = $isOverridden;
        return $this;
    }

    /**
     * @return bool
     */
    public function isActive(): bool
    {
        // Um plugin só pode estar ativo se não estiver arquivado.
        return $this->active && !$this->archived; 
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
     * @return bool
     */
    public function isArchived(): bool
    {
        return $this->archived;
    }

    /**
     * @param bool $archived
     * @return self
     */
    public function setArchived(bool $archived): self
    {
        $this->archived = $archived;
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
    public function getType(): string
    {
        return $this->type;
    }

    /**
     * @param string $type
     * @return self
     */
    public function setType(string $type): self
    {
        $this->type = $type;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getCreated(): \DateTimeImmutable
    {
        return $this->created;
    }

    /**
     * @param \DateTimeImmutable $created
     * @return self
     */
    public function setCreated(\DateTimeImmutable $created): self
    {
        $this->created = $created;
        return $this;
    }

    /**
     * @return \DateTimeImmutable
     */
    public function getUpdated(): \DateTimeImmutable
    {
        return $this->updated;
    }

    /**
     * @param \DateTimeImmutable $updated
     * @return self
     */
    public function setUpdated(\DateTimeImmutable $updated): self
    {
        $this->updated = $updated;
        return $this;
    }
}