<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Enum\BankCode;
use App\Bundles\PaymentBundle\Enum\PixKeyType;
use App\Bundles\PaymentBundle\Repository\PixAccountRepository;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use App\Contracts\EncryptedFieldInterface;
use App\Entity\User;
use App\Security\Crypto\EncryptedField;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: PixAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__pix_account')]
#[ORM\HasLifecycleCallbacks]
class PixAccount implements EncryptedFieldInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    // Relacionamento com o perfil de trabalho (comercial, afiliado, etc)
    #[ORM\OneToOne(inversedBy: 'pixAccount', targetEntity: WorkspaceProfile::class, cascade: ['persist', 'remove'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    #[ORM\Column(length: 20, enumType: PixKeyType::class)]
    private ?PixKeyType $pixKeyType = null;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $pixKeyValue;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $pixAccountHolder;

    #[ORM\Column(length: 20, enumType: BankCode::class, nullable: true)]
    private ?BankCode $pixBankName = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isPixEnabled = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getProfile(): WorkspaceProfile
    {
        return $this->profile;
    }

    public function setProfile(WorkspaceProfile $profile): self
    {
        $this->profile = $profile;
        return $this;
    }

    public function getPixKeyType(): ?PixKeyType
    {
        return $this->pixKeyType;
    }

    public function setPixKeyType(PixKeyType $pixKeyType): self
    {
        $this->pixKeyType = $pixKeyType;

        return $this;
    }

    public function getPixKeyValue(): string
    {
        return $this->pixKeyValue;
    }

    public function setPixKeyValue(string $pixKeyValue): self
    {
        $this->pixKeyValue = $pixKeyValue;

        return $this;
    }

    public function getPixAccountHolder(): string
    {
        return $this->pixAccountHolder;
    }

    public function setPixAccountHolder(string $pixAccountHolder): self
    {
        $this->pixAccountHolder = $pixAccountHolder;

        return $this;
    }

    public function getPixBankName(): ?BankCode
    {
        return $this->pixBankName;
    }

    public function setPixBankName(?BankCode $pixBankName): self
    {
        $this->pixBankName = $pixBankName;

        return $this;
    }

    public function isPixEnabled(): bool
    {
        return $this->isPixEnabled;
    }

    public function setPixEnabled(bool $isPixEnabled): self
    {
        $this->isPixEnabled = $isPixEnabled;

        return $this;
    }

    // Implement the EncryptedFieldInterface method
    public function getUser(): ?User
    {
        // Return the user associated with this PixAccount, or null if not applicable.
        return $this->profile? $this->profile->getUser() : null;
    }

    /**
     * Verifica se a conta está totalmente operacional
     */
    public function isFullyEnabled(): bool
    {
        return $this->isPixEnabled && $this->pixKeyType !== null && !empty($this->pixKeyValue) && !empty($this->pixAccountHolder);
    }
    
}