<?php

namespace App\Entity;

use App\Contracts\EncryptedFieldInterface;
use App\Enum\UserIdentificationStatus;
use App\Repository\UserIdentificationRepository;
use App\Security\Crypto\EncryptedField;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserIdentificationRepository::class)]
#[ORM\Table(name: 'user__identification')]
class UserIdentification implements EncryptedFieldInterface
{
    #[ORM\Id]
    #[ORM\Column(type: 'integer', name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'identification')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?User $user = null;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $documentCpf;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $fullName;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $birthDate;

    #[ORM\Column(type: Types::STRING, length: 20, enumType: UserIdentificationStatus::class, nullable: true)]
    private ?UserIdentificationStatus $status = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $rejectionNote = null;

    #[ORM\Column(type: Types::INTEGER)]
    private int $failedAttempts = 0;

    #[ORM\Column(type: Types::JSON, nullable: true)]
    private ?array $metadata = [];

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: false)]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $verifiedAt = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function setUser(?User $user): self
    {
        $this->user = $user;
        return $this;
    }

    public function getDocumentCpf()
    {
        return $this->documentCpf;
    }

    public function setDocumentCpf($documentCpf): self
    {
        $this->documentCpf = $documentCpf;
        return $this;
    }

    public function getFullName()
    {
        return $this->fullName;
    }

    public function setFullName($fullName): self
    {
        $this->fullName = $fullName;
        return $this;
    }

    public function getBirthDate()
    {
        return $this->birthDate;
    }

    public function setBirthDate($birthDate): self
    {
        $this->birthDate = $birthDate;
        return $this;
    }

    public function getStatus(): ?UserIdentificationStatus
    {
        return $this->status;
    }

    public function setStatus(UserIdentificationStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function getRejectionNote(): ?string
    {
        return $this->rejectionNote;
    }

    public function setRejectionNote(?string $rejectionNote): self
    {
        $this->rejectionNote = $rejectionNote;
        return $this;
    }

    public function getFailedAttempts(): int
    {
        return $this->failedAttempts;
    }

    public function setFailedAttempts(int $failedAttempts): self
    {
        $this->failedAttempts = $failedAttempts;
        return $this;
    }

    public function getMetadata(): ?array
    {
        return $this->metadata;
    }

    public function setMetadata(?array $metadata): self
    {
        $this->metadata = $metadata;
        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getVerifiedAt(): ?\DateTimeImmutable
    {
        return $this->verifiedAt;
    }

    public function setVerifiedAt(?\DateTimeImmutable $verifiedAt): self
    {
        $this->verifiedAt = $verifiedAt;

        return $this;
    }
        
    public function canTransact(): bool
    {
        // Está verificado
        if ($this->status->isVerified()) {
            return true;
        }

        // Está pendente E nunca falhou (Primeira tentativa)
        if ($this->status->isPending() && $this->failedAttempts === 0) {
            return true;
        }

        // Qualquer outro caso (Rejeitado ou Pendente após falha anterior) está bloqueado
        return false;
    }

    /**
     * Helper para saber se é uma reanálise (Pendente mas já falhou antes)
     */
    public function isReanalysis(): bool
    {
        return $this->status === UserIdentificationStatus::PENDING && $this->failedAttempts > 0;
    }
}