<?php

namespace App\Bundles\PaymentBundle\Event;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Enum\PaymentStatus;

/**
 * Disparado quando o pagamento falha (FAILED)
 */
final class PaymentFailedEvent extends AbstractPaymentEvent {
    
    public function __construct(
        private readonly Gateway $gateway,
        private readonly string $gatewayId, // ID no Stripe (ch_...) ou MP
        private readonly ?int $paymentId = null,
        private readonly ?PaymentStatus $previousStatus = null,
        private readonly ?string $errorMessage = null // Mensagem de erro detalhada (ex: "Cartão recusado: saldo insuficiente")
    ) {
        parent::__construct($gateway, $gatewayId, $paymentId, $previousStatus);
    }

    public function getErrorMessage(): ?string
    {
        return $this->errorMessage;
    }
}