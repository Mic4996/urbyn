<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Repository\StripeConnectAccountRepository;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: StripeConnectAccountRepository::class)]
#[ORM\Table(name: 'payment_bundle__stripe_connect_account')]
class StripeConnectAccount
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: Types::INTEGER)]
    private ?int $id = null;

    // Relacionamento com o perfil de trabalho (comercial, afiliado, etc)
    #[ORM\OneToOne(inversedBy: 'stripeConnectAccount', targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    // ID da Conta Stripe (ex: acct_1Q1abc2DEFghi). Não pode ser nulo e é único.
    #[ORM\Column(type: Types::STRING, length: 64, unique: true, nullable: false)]
    private string $accountId;

    // Código do País (ex: BR, US). Não pode ser nulo e é de 2 caracteres.
    #[ORM\Column(type: Types::STRING, length: 2, nullable: false)]
    private string $country;

    // E-mail da Conta Stripe.
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    private string $email;

    // Tipo de negócio ('individual', 'company', etc.). Nulo até o onboarding.
    #[ORM\Column(type: Types::STRING, length: 20, nullable: true)]
    private ?string $businessType = null;

    // Data de criação do registro no Urbyn.
    #[ORM\Column(type: Types::DATETIMETZ_IMMUTABLE, nullable: true)]
    private ?\DateTimeImmutable $createdAt = null;

    // Se o onboarding básico foi concluído.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $detailsSubmitted = null;

    // Se a conta pode processar cobranças.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $chargesEnabled = null;

    // Se a conta pode receber repasses/saques.
    #[ORM\Column(type: Types::BOOLEAN, nullable: true)]
    private ?bool $payoutsEnabled = null;

    public function __construct(WorkspaceProfile $profile, string $accountId, string $email, string $country = 'BR')
    {
        $this->profile = $profile;
        $this->accountId = $accountId;
        $this->email = $email;
        $this->country = $country;
        $this->createdAt = new \DateTimeImmutable();
    }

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

    public function getAccountId(): string
    {
        return $this->accountId;
    }

    public function setAccountId(string $accountId): static
    {
        $this->accountId = $accountId;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): static
    {
        $this->country = $country;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): static
    {
        $this->email = $email;

        return $this;
    }

    public function getBusinessType(): ?string
    {
        return $this->businessType;
    }

    public function setBusinessType(?string $businessType): static
    {
        $this->businessType = $businessType;

        return $this;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(?\DateTimeImmutable $createdAt): static
    {
        $this->createdAt = $createdAt;

        return $this;
    }

    public function isDetailsSubmitted(): ?bool
    {
        return $this->detailsSubmitted;
    }

    public function setDetailsSubmitted(?bool $detailsSubmitted): static
    {
        $this->detailsSubmitted = $detailsSubmitted;

        return $this;
    }

    public function isChargesEnabled(): ?bool
    {
        return $this->chargesEnabled;
    }

    public function setChargesEnabled(?bool $chargesEnabled): static
    {
        $this->chargesEnabled = $chargesEnabled;

        return $this;
    }

    public function isPayoutsEnabled(): ?bool
    {
        return $this->payoutsEnabled;
    }

    public function setPayoutsEnabled(?bool $payoutsEnabled): static
    {
        $this->payoutsEnabled = $payoutsEnabled;

        return $this;
    }

    /**
     * Verifica se a conta está totalmente operacional (detalhes enviados, cobranças e repasses habilitados).
     */
    public function isFullyEnabled(): bool
    {
        return $this->detailsSubmitted && $this->chargesEnabled && $this->payoutsEnabled;
    }
}
