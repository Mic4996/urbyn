<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use App\Entity\User;
use App\Enum\SubscriptionStatus;
use App\Repository\UserSubscriptionRepository;

#[ORM\Entity(repositoryClass: UserSubscriptionRepository::class)]
#[ORM\Table(name: 'user_subscriptions')]
#[ORM\HasLifecycleCallbacks]

/**
 * @deprecated Esta entidade está obsoleta e será removida em futuras versões. Use App\Entity\Subscription no lugar.
 */
class UserSubscription
{
    // Usando o ID da Stripe como ID primário local
    #[ORM\Id]
    #[ORM\Column(type: 'string', name: 'subscriptionId', length: 255)] // ID da Stripe
    private string $subscriptionId;

    /**
     * Usuário associado a assinatura.
     * * - Essa relação permite que um usuário tenha apenas uma assinatura ativa por vez.
     * @var User
     */
    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'subscription' , cascade: ['persist'])]
    #[ORM\JoinColumn(onDelete: 'CASCADE', nullable: false)]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Product::class, cascade: ['persist'])]
    #[ORM\JoinColumn(onDelete: 'RESTRICT', nullable: false)]
    private Product $product;

    /**
     * Status da assinatura do usuário.
     * 
     * @var SubscriptionStatus
     */
    #[ORM\Column(type: 'string', name:'subscriptionStatus', enumType: SubscriptionStatus::class, length: 50, options: ['default' => SubscriptionStatus::INCOMPLETE])]
    private SubscriptionStatus $subscriptionStatus = SubscriptionStatus::INCOMPLETE;

    /**
     * Data de criação.
     * @var \DateTime
     */
    #[ORM\Column(type: 'datetime', name: 'createdAt')]
    private \DateTime $createdAt;

    /**
     * Data de finalização dos dias grátis.
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'trialEndsAt', nullable: true)]
    private ?\DateTime $trialEndsAt = null;

    /**
     * Data de início do período atual.
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'currentPeriodStart', nullable: true)]
    private ?\DateTime $currentPeriodStart = null;

    /**
     * Data de finalização do período atual.
     * @var \DateTime|null
     */
    #[ORM\Column(type: 'datetime', name: 'currentPeriodEnd', nullable: true)]
    private ?\DateTime $currentPeriodEnd = null;

    #[ORM\PrePersist]
    public function onPrePersist(): void
    {
        $now = new \DateTime();
        $this->createdAt = $now;
    }

    /**
     * Obtem o plano associado
     * @return User
     */
    public function getUser(): User
    {
        return $this->user;
    }

    /**
     * Define o usuário associado ao plano.
     * @param User $user
     * @return self
     */
    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Obtem o produto associado ao plano.
     * @return Product
     */
    public function getProduct(): Product
    {
        return $this->product;
    }

    /**
     * Define o produto associado ao plano.
     * @param Product $product
     * @return self
     */
    public function setProduct(Product $product): self
    {
        $this->product = $product;
        return $this;
    }

    /**
     * Obtem o status da assinatura do usuário.
     * @return SubscriptionStatus
     */
    public function getSubscriptionStatus(): SubscriptionStatus
    {
        return $this->subscriptionStatus;
    }

    /**
     * Define o status da assinatura do usuário.
     *
     * @param SubscriptionStatus|string|null $status
     * @return self
     *
     * @throws \InvalidArgumentException Se o status for inválido.
     */
    public function setSubscriptionStatus(SubscriptionStatus|string|null $status): self
    {
        if ($status instanceof SubscriptionStatus) {
            $this->subscriptionStatus = $status;
            return $this;
        }

        if (is_string($status)) {
            $enum = SubscriptionStatus::tryFrom($status);
            if ($enum === null) {
                throw new \InvalidArgumentException("Invalid subscription status string: '$status'");
            }

            $this->subscriptionStatus = $enum;
            return $this;
        }

        throw new \InvalidArgumentException("Invalid subscription status type: " . gettype($status));
    }


    /**
     * Retorna se o plano está ativo.
     * @return bool Verdadeiro se o plano está ativo, falso caso contrário.
     */
    public function isActive(): bool
    {
        return $this->subscriptionStatus->isActive();
    }

    /**
     * Retorna se o plano está em período de teste.
     * @return bool Verdadeiro se o plano está em período de teste, falso caso contrário.
     */
    public function isTrial(): bool
    {
        return $this->subscriptionStatus->isTrial();
    }

    /**
     * Retorna se o plano está cancelado.
     * @return bool Verdadeiro se o plano está cancelado, falso caso contrário.
     */
    public function isCanceled(): bool
    {
        return $this->subscriptionStatus->isCanceled();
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
     * Retorna o número de dias restantes do período de teste.
     * @return int Número de dias restantes.
     */
    public function getTrialDaysLeft(): int
    {
        if ($this->trialEndsAt === null) {
            return 0;
        }

        $now = new \DateTime();
        $interval = $now->diff($this->trialEndsAt);
        return (int)$interval->format('%a');
    }

    /**
     * Retorna se o plano está em período de teste.
     * @return bool Verdadeiro se o plano está em período de teste, falso caso contrário.
     */
    public function isInTrialPeriod(): bool
    {
        return $this->trialEndsAt !== null && new \DateTime() < $this->trialEndsAt;
    }


   /**
     * ID da assinatura na plataforma de pagamento (ex: Stripe).
     * @var string
     */
    public function getSubscriptionId(): string
    {
        return $this->subscriptionId;
    }

    /**
     * Define o ID da assinatura na plataforma de pagamento (ex: Stripe).
     * @param string $subscriptionId
     * @return self
     */
    public function setSubscriptionId(string $subscriptionId): self
    {
        $this->subscriptionId = $subscriptionId;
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