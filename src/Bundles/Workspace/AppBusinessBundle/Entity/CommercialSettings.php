<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialSettingsRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

#[ORM\Entity(repositoryClass: CommercialSettingsRepository::class)]
#[ORM\Table(name: 'commercial__settings')]
#[ORM\HasLifecycleCallbacks]
class CommercialSettings
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: CommercialAccount::class, inversedBy: 'settings', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommercialAccount $commercialAccount;

    #[ORM\Column(type: 'datetime_immutable', name: 'modifiedAt')]
    private \DateTimeImmutable $modifiedAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'createdAt')]
    private \DateTimeImmutable $createdAt;

    /**
     * Define se o perfil esta ativo.
     * @var bool
     */
    #[ORM\Column(type: 'boolean', name: 'isActive', options: ['default' => false])]
    private bool $isActive = false;

    /**
     * Mensagem de ausência.
     * @var string|null
     */
    #[ORM\Column(type: 'string', name: 'absenceMessage', length: 255, nullable: true)]
    #[Assert\Length(max: 255, maxMessage: 'Absence message must be at most {{ limit }} characters long')]
    private ?string $absenceMessage = null;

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

    public function setCommercialAccount(CommercialAccount $commercialAccount): self
    {
        $this->commercialAccount = $commercialAccount;
        return $this;
    }

    public function getCommercialAccount(): CommercialAccount
    {
        return $this->commercialAccount;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getModifiedAt(): \DateTimeImmutable
    {
        return $this->modifiedAt;
    }

    public function setModifiedAt(\DateTimeImmutable $modifiedAt): self
    {
        $this->modifiedAt = $modifiedAt;
        return $this;
    }

    public function getIsActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): self
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getAbsenceMessage(): ?string
    {
        return $this->absenceMessage;
    }

    public function setAbsenceMessage(?string $absenceMessage): self
    {
        $this->absenceMessage = $absenceMessage;
        return $this;
    }
}
