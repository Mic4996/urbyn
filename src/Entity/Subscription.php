<?php

namespace App\Entity;

use App\Enum\ProfileType;
use App\Enum\SubscriptionStatus;
use App\Repository\SubscriptionRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SubscriptionRepository::class)]
#[ORM\Table(name: 'subscriptions')]
#[ORM\HasLifecycleCallbacks]
class Subscription
{
    #[ORM\Id]
    #[ORM\Column(type: Types::INTEGER, name: 'id')]
    #[ORM\GeneratedValue(strategy: 'AUTO')]
    private ?int $id = null;

    #[ORM\Column(type: Types::STRING, length: 255)] // ID da Stripe
    private string $stripeId;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'subscription' , cascade: ['persist'])]
    #[ORM\JoinColumn(onDelete: 'CASCADE', nullable: false)]
    private User $user;

    #[ORM\Column(type: Types::STRING, length: 255)]
    private string $name;

    #[ORM\Column(type: Types::INTEGER)]
    private int $price;

    // Recursos (entitlements)
    #[ORM\Column(type: 'json')]
    private array $features = []; 

    // Tipo de perfil (Extraído do metadata do produto no Stripe no momento do sync)
    #[ORM\Column(type: Types::STRING, enumType: ProfileType::class, length: 50)]
    private ProfileType $profileType;

    /**
     * Status da assinatura do usuário.
     */
    #[ORM\Column(type: Types::STRING, enumType: SubscriptionStatus::class, length: 50)]
    private SubscriptionStatus $status = SubscriptionStatus::INCOMPLETE;

    /**
     * Data de criação.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE)]
    private \DateTime $createdAt;

    /**
     * Data de finalização dos dias grátis.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $trialEndsAt = null;

    /**
     * Data de início do período atual.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $currentPeriodStart = null;

    /**
     * Data de finalização do período atual.
     */
    #[ORM\Column(type: Types::DATETIME_MUTABLE, nullable: true)]
    private ?\DateTime $currentPeriodEnd = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTime();
        $this->createdAt = $now;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStripeId(): string
    {
        return $this->stripeId;
    }

    public function setStripeId(string $stripeId): self
    {
        $this->stripeId = $stripeId;
        return $this;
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

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;
        return $this;
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function setPrice(int $price): self
    {
        $this->price = $price;
        return $this;
    }

    public function getFeatures(): array
    {
        return $this->features;
    }

    public function setFeatures(array $features): self
    {
        $this->features = $features;
        return $this;
    }
    
    public function hasFeature(string $key): bool
    {
        return in_array($key, $this->features);
    }

    /**
     * Obtem o tipo de perfil
     */
    public function getProfileType(): ProfileType
    {
        return $this->profileType;
    }

    public function setProfileType(ProfileType $profileType): self
    {
        $this->profileType = $profileType;
        return $this;
    }

    /**
     * Obtem o status da assinatura do usuário.
     * @return SubscriptionStatus
     */
    public function getStatus(): SubscriptionStatus
    {
        return $this->status;
    }

    /**
     * Define o status da assinatura do usuário.
     *
     * @param SubscriptionStatus $status
     * @return self
     */
    public function setStatus(SubscriptionStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    /**
     * Obtem a data de criação do plano.
     * @return \DateTime
     */
    public function getCreatedAt(): \DateTime
    {
        return $this->createdAt;
    }

    /**
     * Obtem a data de finalização dos dias grátis.
     * @return \DateTime|null
     */
    public function getTrialEndsAt(): ?\DateTime
    {
        return $this->trialEndsAt;
    }

    /**
     * Define a data de finalização dos dias grátis.
     *
     * @param \DateTime|int|null $trialEndsAt
     * @return self
     *
     * @throws \InvalidArgumentException Se o tipo não for suportado.
     */
    public function setTrialEndsAt(\DateTime|int|null $trialEndsAt): self
    {
        if ($trialEndsAt instanceof \DateTime) {
            $this->trialEndsAt = $trialEndsAt;
        } elseif (is_int($trialEndsAt)) {
            $this->trialEndsAt = new \DateTime('@' . $trialEndsAt);
        } elseif ($trialEndsAt === null) {
            $this->trialEndsAt = null;
        } else {
            throw new \InvalidArgumentException("Invalid type for trialEndsAt: " . gettype($trialEndsAt));
        }

        return $this;
    }

    /**
     * Obtem a data de início do período atual.
     * @return \DateTime|null
     */
    public function getCurrentPeriodStart(): ?\DateTime
    {
        return $this->currentPeriodStart;
    }

    /**
     * Define a data de início do período atual.
     *
     * @param \DateTime|int|null $currentPeriodStart
     * @return self
     *
     * @throws \InvalidArgumentException Se o tipo não for suportado.
     */
    public function setCurrentPeriodStart(\DateTime|int|null $currentPeriodStart): self
    {
        if ($currentPeriodStart instanceof \DateTime) {
            $this->currentPeriodStart = $currentPeriodStart;
        } elseif (is_int($currentPeriodStart)) {
            $this->currentPeriodStart = new \DateTime('@' . $currentPeriodStart);
        } elseif ($currentPeriodStart === null) {
            $this->currentPeriodStart = null;
        } else {
            throw new \InvalidArgumentException("Invalid type for currentPeriodStart: " . gettype($currentPeriodStart));
        }

        return $this;
    }


    /**
     * Obtem a data de finalização do período atual.
     * @return \DateTime|null
     */
    public function getCurrentPeriodEnd(): ?\DateTime
    {
        return $this->currentPeriodEnd;
    }

    /**
     * Define a data de finalização do período atual.
     *
     * @param \DateTime|int|null $currentPeriodEnd
     * @return self
     *
     * @throws \InvalidArgumentException Se o tipo não for suportado.
     */
    public function setCurrentPeriodEnd(\DateTime|int|null $currentPeriodEnd): self
    {
        if ($currentPeriodEnd instanceof \DateTime) {
            $this->currentPeriodEnd = $currentPeriodEnd;
        } elseif (is_int($currentPeriodEnd)) {
            $this->currentPeriodEnd = new \DateTime('@' . $currentPeriodEnd);
        } elseif ($currentPeriodEnd === null) {
            $this->currentPeriodEnd = null;
        } else {
            throw new \InvalidArgumentException("Invalid type for currentPeriodEnd: " . gettype($currentPeriodEnd));
        }

        return $this;
    }

}