<?php

namespace App\Bundles\Core\Contracts\Order;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Enum\Payment\PaymentFlow;
use App\Entity\User;
use App\Bundles\Core\Enum\Order\DeliveryType;
use App\Bundles\PaymentBundle\Contract\PayableItemInterface;
use Doctrine\Common\Collections\Collection;

interface OrderInterface
{
    // Identificação
    public function getId(): ?int;
    
    // Essencial no CheckoutManager
    public function getWorkspace(): WorkspaceProfile;
    public function getUser(): ?User;

    // Rotas (Útil para redirecionamentos pós-pagamento)
    public function getManagerDetailRoute(): string;
    public function getClientDetailRoute(): string;

    // Itens e Totais
    /**
     * @return Collection<int, PayableItemInterface>
     */
    public function getItems(): Collection;
    public function getSubtotalCents(): int;
    public function getTotalCents(): int;
    public function getItemsCount(): int;

    // Logística
    public function getDeliveryType(): ?DeliveryType;
    public function setDeliveryType(?DeliveryType $type): self;
    public function getShippingFeeCents(): int;
    public function setShippingFeeCents(int $fee): self;

    // Fluxo de Pagamento
    public function getPaymentFlow(): ?PaymentFlow;
    public function setPaymentFlow(?PaymentFlow $flow): self;
}