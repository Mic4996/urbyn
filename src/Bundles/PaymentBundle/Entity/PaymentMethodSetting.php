<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Repository\PaymentMethodSettingRepository;
use App\Bundles\PluginsBundle\Enum\Booking\PaymentMethod;
use App\Bundles\Workspace\Entity\WorkspaceProfile;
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
    private bool $enableManualPix = false; // Chave Pix ou QR manual

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $enableCashOnDelivery = false; // Pagamento na entrega/retirada

    public function getEnableOnlinePayment(): bool { return $this->enableOnlinePayment; }
    public function getEnableManualPix(): bool { return $this->enableManualPix; }
    public function getEnableCashOnDelivery(): bool { return $this->enableCashOnDelivery; }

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

    public function setEnableManualPix(bool $enableManualPix): self
    {
        $this->enableManualPix = $enableManualPix;
        return $this;
    }

    public function setEnableCashOnDelivery(bool $enableCashOnDelivery): self
    {
        $this->enableCashOnDelivery = $enableCashOnDelivery;
        return $this;
    }
    
    public function getEnabledMethods(): array
    {
        $methods = [];

        if ($this->enableOnlinePayment) {
            $methods[] = PaymentMethod::ONLINE;
        }
        if ($this->enableManualPix) {
            $methods[] = PaymentMethod::PIX_MANUAL;
        }
        if ($this->enableCashOnDelivery) {
            $methods[] = PaymentMethod::CASH_ON_DELIVERY;
        }

        return $methods;
    }
}
