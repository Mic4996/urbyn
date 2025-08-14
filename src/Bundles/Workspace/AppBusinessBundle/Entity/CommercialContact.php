<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialContactRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: CommercialContactRepository::class)]
#[ORM\Table(name: 'commercial__contacts')]
#[ORM\HasLifecycleCallbacks]
class CommercialContact
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: CommercialAccount::class, inversedBy: 'contact')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private CommercialAccount $commercialAccount;

    #[ORM\Column(type: 'string', name: 'phone', length: 20)]
    private string $phone;

    #[ORM\Column(type: 'string', name: 'email', length: 255, nullable: true)]
    private ?string $email = null;

    #[ORM\Column(type: 'boolean', name: 'isPhoneWhatsapp', options: ['default' => false])]
    private bool $phoneIsWhatsapp = false;

    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTimeInterface $createdAt;

    #[ORM\Column(type: 'datetime', name: 'modifiedAt')]
    private \DateTimeInterface $modifiedAt;

    // Getters e Setters
    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCommercialAccount(): CommercialAccount
    {
        return $this->commercialAccount;
    }

    public function setCommercialAccount(CommercialAccount $commercialAccount): self
    {
        $this->commercialAccount = $commercialAccount;
        return $this;
    }

    // Métodos de data/hora
    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }

    public function getModifiedAt(): \DateTimeInterface
    {
        return $this->modifiedAt;
    }

    public function setModifiedAt(\DateTimeInterface $modifiedAt): self
    {
        $this->modifiedAt = $modifiedAt;
        return $this;
    }

    public function getEmail(): ?string
    {
        return $this->email;
    }

    public function setEmail(?string $email): self
    {
        $this->email = $email;
        return $this;
    }

    public function getPhone(bool $format = true): string
    {
        if ($format) {
            // Formata o telefone para o padrão brasileiro
            return preg_replace('/(\d{2})(\d{2})(\d{4,5})(\d{4})/', '$1 $2 $3-$4', $this->phone);
        }
        return $this->phone;
    }

    public function setPhone(string $phone): self
    {
        // Remove caracteres não numéricos
        $phone = preg_replace('/\D/', '', $phone);
        $this->phone = $phone;
        return $this;
    }

    public function getPhoneIsWhatsapp(): bool
    {
        return $this->phoneIsWhatsapp;
    }

    public function setPhoneIsWhatsapp(bool $phoneIsWhatsapp): self
    {
        $this->phoneIsWhatsapp = $phoneIsWhatsapp;
        return $this;
    }

    // Callbacks do Doctrine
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
}