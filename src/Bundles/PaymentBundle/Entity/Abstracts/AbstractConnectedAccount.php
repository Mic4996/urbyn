<?php

namespace App\Bundles\PaymentBundle\Entity\Abstracts;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Contract\ConnectedAccountInterface;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use App\Bundles\PaymentBundle\Entity\Payment;
use App\Bundles\PaymentBundle\Entity\StripeConnectAccount;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Common\Traits\TimestampableTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'payment_bundle__connected_accounts')]
#[ORM\InheritanceType('JOINED')]
#[ORM\DiscriminatorColumn(name: 'gateway_type', type: 'string')]
#[ORM\DiscriminatorMap([
    'stripe' => StripeConnectAccount::class,
    'mercadopago' => MercadoPagoConnectAccount::class,
])]
#[ORM\HasLifecycleCallbacks]
abstract class AbstractConnectedAccount implements ConnectedAccountInterface
{
    use TimestampableTrait;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    protected ?int $id = null;

    #[ORM\ManyToOne(targetEntity: WorkspaceProfile::class, inversedBy: 'connectedAccounts', fetch: 'LAZY')]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?WorkspaceProfile $profile = null;

    // ID da Conta Gateway. Não pode ser nulo e é único.
    #[ORM\Column(type: Types::STRING, length: 64, unique: true, nullable: false)]
    protected string $accountId;

    #[ORM\Column(type: Types::STRING, enumType: ConnectedAccountStatus::class, length: 20, options: ['default' => 'pending'])]
    protected ConnectedAccountStatus $status = ConnectedAccountStatus::PENDING;

    // E-mail da Conta.
    #[ORM\Column(type: Types::STRING, length: 255, nullable: false)]
    protected string $email;

    // Código do País (ex: BR, US). Não pode ser nulo e é de 2 caracteres.
    #[ORM\Column(type: Types::STRING, length: 2, nullable: false)]
    protected string $country = 'BR';

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    protected bool $allowPix = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    protected bool $allowCreditCard = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    protected bool $allowTicket = false;

    #[ORM\Column(type: Types::BOOLEAN, options: ['default' => false])]
    protected bool $isDefault = false;

    #[ORM\Column(type: 'string', length: 20, enumType: Gateway::class)]
    protected Gateway $gateway;

    /**
     * Histórico de pagamentos associados a esta conta conectada.
     */
    #[ORM\OneToMany(mappedBy: 'connectedAccount', targetEntity: Payment::class, cascade: ['persist', 'remove'])]
    #[ORM\OrderBy(['createdAt' => 'DESC'])] // O mais recente primeiro
    protected Collection $payments;

    public function __construct()
    {
        $this->payments = new ArrayCollection();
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

    public function setAccountId(string $accountId): self
    {
        $this->accountId = $accountId;

        return $this;
    }

    public function getCountry(): string
    {
        return $this->country;
    }

    public function setCountry(string $country): self
    {
        $this->country = $country;

        return $this;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): self
    {
        $this->email = $email;

        return $this;
    }

    public function setStatus(ConnectedAccountStatus $status): self
    {
        $this->status = $status;
        return $this;
    }

    public function isAllowPix(): bool
    {
        return $this->allowPix;
    }

    public function setAllowPix(bool $allowPix): self
    {
        $this->allowPix = $allowPix;
        return $this;
    }

    public function isAllowCreditCard(): bool
    {
        return $this->allowCreditCard;
    }

    public function setAllowCreditCard(bool $allowCreditCard): self
    {
        $this->allowCreditCard = $allowCreditCard;
        return $this;
    }

    public function isAllowTicket(): bool
    {
        return $this->allowTicket;
    }

    public function setAllowTicket(bool $allowTicket): self
    {
        $this->allowTicket = $allowTicket;
        return $this;
    }

    public function isDefault(): bool
    {
        return $this->isDefault;
    }

    public function setIsDefault(bool $isDefault): self
    {
        $this->isDefault = $isDefault;
        return $this;
    }

    /**
     * Retorna o histórico completo
     */
    public function getPayments(): Collection
    {
        return $this->payments;
    }

    /**
     * Helper para pegar o pagamento atual (o mais recente)
     */
    public function getLastPayment(): ?Payment
    {
        return $this->payments->first() ?: null;
    }

    public function addPayment(Payment $payment): self
    {
        if (!$this->payments->contains($payment)) {
            $this->payments->add($payment);
            $payment->setConnectedAccount($this);
        }
        return $this;
    }

    public function getGateway(): Gateway
    {
        return $this->gateway;
    }
}