<?php

namespace App\Bundles\Core\Entity\Workspace;

use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\Workspace\Commercial\Entity\CommercialAccount;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileInterface;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Entity\User;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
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

    #[ORM\Column(type: 'string', length: 20, nullable: true, enumType: Gateway::class)]
    protected ?Gateway $preferredGateway = null;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: PaymentMethodSetting::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?PaymentMethodSetting $paymentMethodSetting = null;

    #[ORM\OneToOne(mappedBy: 'profile', targetEntity: Contact::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected ?Contact $contact = null;

    #[ORM\OneToMany(mappedBy: 'profile', targetEntity: Address::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    protected Collection $addresses;

    #[ORM\OneToOne(targetEntity: WeekdayHour::class, mappedBy: 'profile', cascade: ['persist'], orphanRemoval: true)]
    protected ?WeekdayHour $weekdayHour = null;

    #[ORM\Column(type: 'string', name: 'name', length: 120)]
    protected string $name;

    public function __construct()
    {
        $this->addresses = new ArrayCollection();
    }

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

    public function getPreferredGateway(): ?Gateway
    {
        return $this->preferredGateway;
    }

    public function setPreferredGateway(?Gateway $preferredGateway): self
    {
        $this->preferredGateway = $preferredGateway;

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
    
    /**
     * Obtém os endereços do perfil, ordenados pelo endereço principal primeiro.
     * @return Collection
     */
    public function getAddresses(): Collection
    {
        // Converte a coleção para um array
        $addressesArray = $this->addresses->toArray();

        // Ordena o array pelo campo isMainAddress (endereço principal primeiro)
        uasort($addressesArray, function (Address $a, Address $b) {
            // Se $a for o endereço principal, ele vem antes de $b
            if ($a->isMainAddress() && !$b->isMainAddress()) {
                return -1;
            }
            // Se $b for o endereço principal, ele vem antes de $a
            if (!$a->isMainAddress() && $b->isMainAddress()) {
                return 1;
            }
            // Se ambos forem principais ou não principais, mantém a ordem original
            return 0;
        });

        // Retorna uma nova coleção com os endereços ordenados
        return new ArrayCollection($addressesArray);
    }

    /**
     * Obtém o endereço principal do perfil.
     * @return Address|null
     */
    public function getMainAddress(): ?Address
    {
        if ($this->addresses->isEmpty()) {
            return null;
        }
        
        foreach ($this->addresses as $address) {
            if ($address->isMainAddress()) {
                return $address;
            }
        }
        return null;
    }

    /**
     * Adiciona um endereço ao perfil.
     * @param Address $address
     * @return self
     */
    public function addAddress(Address $address): self
    {
        if (!$this->addresses->contains($address)) {
            $this->addresses->add($address);
            $address->setProfile($this);
        }
        return $this;
    }

    /**
     * Obtém o horário de funcionamento do perfil.
     * @return WeekdayHour|null
     */
    public function getWeekdayHour(): ?WeekdayHour
    {
        return $this->weekdayHour;
    }

    /**
     * Define o horário de funcionamento do perfil.
     * @param WeekdayHour|null $weekdayHour
     * @return self
     */
    public function setWeekdayHour(?WeekdayHour $weekdayHour): self
    {
        // Garante a relação bidirecional
        if ($weekdayHour && $weekdayHour->getProfile() !== $this) {
            $weekdayHour->setProfile($this);
        }
        $this->weekdayHour = $weekdayHour;
        return $this;
    }
}
