<?php

namespace App\Bundles\Workspace\Entity;

use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\Workspace\CommercialBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Repository\WorkspaceProfileRepository;
use App\Entity\User;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: WorkspaceProfileRepository::class)]
#[ORM\Table(name: 'workspace_profiles')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'profile_type', type: 'string')]
/* 'affiliate'  => \App\Bundles\Workspace\AppAffiliateBundle\Entity\AffiliateProfile::class, */
#[ORM\DiscriminatorMap([
    'commercial' => CommercialAccount::class,
])]
abstract class WorkspaceProfile implements WorkspaceProfileInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'workspaceProfiles', cascade: ['persist'])]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected User $user;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: StripeConnectAccount::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?StripeConnectAccount $stripeConnectAccount = null;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: MercadoPagoConnectAccount::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?MercadoPagoConnectAccount $mercadoPagoConnectAccount = null;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: PaymentMethodSetting::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?PaymentMethodSetting $paymentMethodSetting = null;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: Contact::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?Contact $contact = null;

    #[ORM\Column(type: 'string', name: 'name', length: 120)]
    protected string $name;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function setUser(User $user): self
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

    public function getStripeConnectAccount(): ?StripeConnectAccount
    {
        return $this->stripeConnectAccount;
    }

    public function setStripeConnectAccount(?StripeConnectAccount $stripeConnectAccount): static
    {
        // set the owning side of the relation if necessary
        if ($stripeConnectAccount !== null && $stripeConnectAccount->getProfile() !== $this) {
            $stripeConnectAccount->setProfile($this);
        }

        $this->stripeConnectAccount = $stripeConnectAccount;

        return $this;
    }

    public function getMercadoPagoConnectAccount(): ?MercadoPagoConnectAccount
    {
        return $this->mercadoPagoConnectAccount;
    }

    public function setMercadoPagoConnectAccount(?MercadoPagoConnectAccount $mercadoPagoConnectAccount): static
    {
        // set the owning side of the relation if necessary
        if ($mercadoPagoConnectAccount !== null && $mercadoPagoConnectAccount->getProfile() !== $this) {
            $mercadoPagoConnectAccount->setProfile($this);
        }

        $this->mercadoPagoConnectAccount = $mercadoPagoConnectAccount;

        return $this;
    }
    
    public function getPaymentMethodSetting(): ?PaymentMethodSetting
    {
        return $this->paymentMethodSetting;
    }

    public function setPaymentMethodSetting(?PaymentMethodSetting $paymentMethodSetting): static
    {
        // set the owning side of the relation if necessary
        if ($paymentMethodSetting !== null && $paymentMethodSetting->getProfile() !== $this) {
            $paymentMethodSetting->setProfile($this);
        }

        $this->paymentMethodSetting = $paymentMethodSetting;

        return $this;
    }
    
    /**
     * Obtém o contato do perfil.
     * @return Contact|null
     */
    public function getContact(): ?Contact
    {
        return $this->contact;
    }

    /**
     * Define o contato do perfil.
     * @param Contact|null $contact
     * @return self
     */
    public function setContact(?Contact $contact): self
    {
        // Garante a relação bidirecional
        if ($contact && $contact->getProfile() !== $this) {
            $contact->setProfile($this);
        }
        $this->contact = $contact;
        return $this;
    }
    
}
