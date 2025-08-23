<?php

namespace App\Bundles\PluginStoreBundle\Entity;

use App\Bundles\PluginStoreBundle\Repository\PluginRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PluginRepository::class)]
#[ORM\Table(name: 'modules__plugins')]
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

    /**
     * Valor unitário do preço em centavos (ex: R$ 10,00 = 1000).
     */
    #[ORM\Column(type: 'integer', name: 'unitAmount', options: ['default' => 0])]
    private int $unitAmount = 0;

    #[ORM\Column(type: 'boolean', name: 'active', options: ['default' => true])]
    private bool $active = true;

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