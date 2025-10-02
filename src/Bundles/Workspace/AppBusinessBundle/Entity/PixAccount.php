<?php

namespace App\Bundles\Workspace\AppBusinessBundle\Entity;

use App\Bundles\Workspace\AppBusinessBundle\Enum\PixKeyType;
use App\Bundles\Workspace\AppBusinessBundle\Repository\PixAccountRepository;
use App\Contracts\EncryptedFieldInterface;
use App\Entity\User;
use App\Security\Crypto\EncryptedField;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: PixAccountRepository::class)]
#[ORM\Table(name: 'commercial__pix_account')]
class PixAccount implements EncryptedFieldInterface
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'pixAccount', targetEntity: CommercialAccount::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?CommercialAccount $commercialAccount = null;

    #[ORM\Column(length: 20, enumType: PixKeyType::class)]
    private ?PixKeyType $pixKeyType = null;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $pixKeyValue = null;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $pixAccountHolder = null;

    #[ORM\Column(type: Types::BINARY, length: 512)]
    #[EncryptedField]
    private $pixBankName = null;

    #[ORM\Column(type: Types::BOOLEAN)]
    private bool $isPixEnabled = false;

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

    public function getPixKeyType(): ?PixKeyType
    {
        return $this->pixKeyType;
    }

    public function setPixKeyType(PixKeyType $pixKeyType): static
    {
        $this->pixKeyType = $pixKeyType;

        return $this;
    }

    public function getPixKeyValue(): ?string
    {
        return $this->pixKeyValue;
    }

    public function setPixKeyValue(string $pixKeyValue): static
    {
        $this->pixKeyValue = $pixKeyValue;

        return $this;
    }

    public function getPixAccountHolder(): ?string
    {
        return $this->pixAccountHolder;
    }

    public function setPixAccountHolder(?string $pixAccountHolder): static
    {
        $this->pixAccountHolder = $pixAccountHolder;

        return $this;
    }

    public function getPixBankName(): ?string
    {
        return $this->pixBankName;
    }

    public function setPixBankName(?string $pixBankName): static
    {
        $this->pixBankName = $pixBankName;

        return $this;
    }

    public function isPixEnabled(): bool
    {
        return $this->isPixEnabled;
    }

    public function setPixEnabled(bool $isPixEnabled): static
    {
        $this->isPixEnabled = $isPixEnabled;

        return $this;
    }

    // Implement the EncryptedFieldInterface method
    public function getUser(): ?User
    {
        // Return the user associated with this PixAccount, or null if not applicable.
        // Adjust this logic as needed for your application's requirements.
        return $this->commercialAccount ? $this->commercialAccount->getUser() : null;
    }
    
}