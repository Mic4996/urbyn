<?php

namespace App\Bundles\PaymentBundle\Entity;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Repository\PaymentMethodSettingRepository;
use App\Enum\PaymentMethod;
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

    #[ORM\Column(type: 'string', length: 50, enumType: Gateway::class, nullable: true)]
    private ?Gateway $defaultOnlinePaymentGateway = null; // Nome tecnico do gateway padrão

    #[ORM\Column(type: 'boolean', options: ['default' => false])]
    private bool $enableCashOnDelivery = false; // Pagamento na entrega/retirada

    public function getEnableOnlinePayment(): bool { return $this->enableOnlinePayment; }
    public function getEnableCashOnDelivery(): bool { return $this->enableCashOnDelivery; }
    public function getDefaultOnlinePaymentGateway(): ?Gateway { return $this->defaultOnlinePaymentGateway; }
    public function setDefaultOnlinePaymentGateway(?Gateway $defaultOnlinePaymentGateway): self
    {
        $this->defaultOnlinePaymentGateway = $defaultOnlinePaymentGateway;
        return $this;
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

    public function setEnableOnlinePayment(bool $enableOnlinePayment): self
    {
        $this->enableOnlinePayment = $enableOnlinePayment;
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
        if ($this->enableCashOnDelivery) {
            $methods[] = PaymentMethod::CASH_ON_DELIVERY;
        }

        return $methods;
    }
}
