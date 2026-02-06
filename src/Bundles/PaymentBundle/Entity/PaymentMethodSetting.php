<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Repository\PaymentMethodSettingRepository;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PaymentMethodSettingRepository::class)]
#[ORM\Table(name: 'payment_bundle__payment_method_setting')]
class PaymentMethodSetting
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne(inversedBy: 'paymentMethodSetting', targetEntity: WorkspaceProfile::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private WorkspaceProfile $profile;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $enableOnlinePayment = false; // Stripe / MercadoPago

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptCash = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptCardOnDelivery = false;

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $acceptPixOnDelivery = false;

    public function getEnableOnlinePayment(): bool { return $this->enableOnlinePayment; }
    public function getEnableCashOnDelivery(): bool 
    {
        return $this->acceptCash || $this->acceptCardOnDelivery || $this->acceptPixOnDelivery;
    }
    public function isAcceptCash(): bool { return $this->acceptCash; }
    public function isAcceptCardOnDelivery(): bool { return $this->acceptCardOnDelivery; }
    public function isAcceptPixOnDelivery(): bool { return $this->acceptPixOnDelivery; }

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

    public function setEnableOnlinePayment(bool $enableOnlinePayment): self
    {
        $this->enableOnlinePayment = $enableOnlinePayment;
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
    
    public function getEnabledMethods(): array
    {
        $methods = [];

        if ($this->getEnableOnlinePayment()) {
            $methods[] = PaymentFlow::ONLINE;
        }
        if ($this->getEnableCashOnDelivery()) {
            $methods[] = PaymentFlow::ON_DELIVERY;
        }

        return $methods;
    }
}
