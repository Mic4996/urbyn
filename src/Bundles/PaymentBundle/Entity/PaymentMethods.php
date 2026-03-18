<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentMethod;
use App\Bundles\PaymentBundle\Enum\Gateway;
use Symfony\Component\Validator\Constraints as Assert;
use App\Bundles\PaymentBundle\Repository\PaymentMethodsRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentMethodsRepository::class)]
#[ORM\Table(name: 'payment_bundle__payment_methods')]
#[Assert\Expression(
    "this.isPixOnlineEnabled() == false or this.getPixOnlineGateway() !== null",
    message: "Você deve selecionar um Gateway para o PIX Online.",
    groups: ['Default', 'Settings']
)]
#[Assert\Expression(
    "this.isCardOnlineEnabled() == false or this.getCardOnlineGateway() !== null",
    message: "Você deve selecionar um Gateway para o Cartão de Crédito.",
    groups: ['Default', 'Settings']
)]
#[Assert\Expression(
    "this.isTicketOnlineEnabled() == false or this.getTicketOnlineGateway() !== null",
    message: "Você deve selecionar um Gateway para o Boleto Bancário.",
    groups: ['Default', 'Settings']
)]
class PaymentMethods
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'paymentMethods', targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    /**
     * PAGAMENTO ONLINE - PIX
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $pixOnlineEnabled = false;

    #[ORM\Column(type: 'string', enumType: Gateway::class, nullable: true)]
    private ?Gateway $pixOnlineGateway = null;

    /**
     * PAGAMENTO ONLINE - CARTÃO
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $cardOnlineEnabled = false;

    #[ORM\Column(type: 'string', enumType: Gateway::class, nullable: true)]
    private ?Gateway $cardOnlineGateway = null;

    /**
     * PAGAMENTO ONLINE - BOLETO
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $ticketOnlineEnabled = false;

    #[ORM\Column(type: 'string', enumType: Gateway::class, nullable: true)]
    private ?Gateway $ticketOnlineGateway = null;

    /**
     * MÉTODOS INTERNOS (CRÉDITO)
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptStoreCredit = false;

    /**
     * MÉTODOS PRESENCIAIS (PAGAMENTO NA ENTREGA/LOCAL)
     */
    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptCash = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptCardOnDelivery = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptPixOnDelivery = false;

    // --- GETTERS E SETTERS ---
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

    public function isPixOnlineEnabled(): bool { return $this->pixOnlineEnabled; }
    public function getPixOnlineGateway(): ?Gateway { return $this->pixOnlineGateway; }

    public function isCardOnlineEnabled(): bool { return $this->cardOnlineEnabled; }
    public function getCardOnlineGateway(): ?Gateway { return $this->cardOnlineGateway; }

    public function isTicketOnlineEnabled(): bool { return $this->ticketOnlineEnabled; }
    public function getTicketOnlineGateway(): ?Gateway { return $this->ticketOnlineGateway; }

    public function isAcceptStoreCredit(): bool { return $this->acceptStoreCredit; }

    public function setAcceptStoreCredit(bool $acceptStoreCredit): self
    {
        $this->acceptStoreCredit = $acceptStoreCredit;
        return $this;
    }
    
    public function isAcceptCash(): bool { return $this->acceptCash; }
    public function isAcceptCardOnDelivery(): bool { return $this->acceptCardOnDelivery; }
    public function isAcceptPixOnDelivery(): bool { return $this->acceptPixOnDelivery; }

    public function setPixOnlineEnabled(bool $pixOnlineEnabled): self
    {
        $this->pixOnlineEnabled = $pixOnlineEnabled;
        return $this;
    }

    public function setPixOnlineGateway(?Gateway $pixOnlineGateway): self
    {
        $this->pixOnlineGateway = $pixOnlineGateway;
        return $this;
    }

    public function setCardOnlineEnabled(bool $cardOnlineEnabled): self
    {
        $this->cardOnlineEnabled = $cardOnlineEnabled;
        return $this;
    }

    public function setCardOnlineGateway(?Gateway $cardOnlineGateway): self
    {
        $this->cardOnlineGateway = $cardOnlineGateway;
        return $this;
    }

    public function setTicketOnlineEnabled(bool $ticketOnlineEnabled): self
    {
        $this->ticketOnlineEnabled = $ticketOnlineEnabled;
        return $this;
    }

    public function setTicketOnlineGateway(?Gateway $ticketOnlineGateway): self
    {
        $this->ticketOnlineGateway = $ticketOnlineGateway;
        return $this;
    }

    public function setAcceptCash(bool $acceptCash): self
    {
        $this->acceptCash = $acceptCash;
        return $this;
    }

    public function setAcceptCardOnDelivery(bool $acceptCardOnDelivery): self
    {
        $this->acceptCardOnDelivery = $acceptCardOnDelivery;
        return $this;
    }

    public function setAcceptPixOnDelivery(bool $acceptPixOnDelivery): self
    {
        $this->acceptPixOnDelivery = $acceptPixOnDelivery;
        return $this;
    }

    /**
     * Retorna se o lojista aceita QUALQUER forma de pagamento presencial
     */
    public function hasOnDeliveryOptions(): bool
    {
        return $this->acceptCash || $this->acceptCardOnDelivery || $this->acceptPixOnDelivery | $this->acceptStoreCredit;
    }

    /**
     * Retorna se o lojista aceita QUALQUER forma de pagamento online
     */
    public function hasOnlineOptions(): bool
    {
        return $this->pixOnlineEnabled || $this->cardOnlineEnabled || $this->ticketOnlineEnabled;
    }

    /**
     * Retorna uma lista de Enums PaymentMethod para todos os métodos ativos.
     * Útil para o checkout iterar e renderizar os botões automaticamente.
     * @return PaymentMethod[]
     */
    public function getEnabledMethodsList(): array
    {
        $methods = [];

        // Online
        if ($this->pixOnlineEnabled) $methods[] = PaymentMethod::PIX;
        if ($this->cardOnlineEnabled) $methods[] = PaymentMethod::CREDIT_CARD;
        if ($this->ticketOnlineEnabled) $methods[] = PaymentMethod::TICKET;

        // Interno
        if ($this->acceptStoreCredit) $methods[] = PaymentMethod::STORE_CREDIT;

        // Presencial
        if ($this->acceptCash) $methods[] = PaymentMethod::CASH;
        if ($this->acceptCardOnDelivery) $methods[] = PaymentMethod::CARD_POS;
        if ($this->acceptPixOnDelivery) $methods[] = PaymentMethod::PIX_DELIVERY;

        return $methods;
    }
}