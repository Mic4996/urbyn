<?php

namespace App\Bundles\PaymentBundle\Event;

/**
 * Disparado quando o pagamento expira (EXPIRED) - Comum em PIX e Boleto
 */
final class PaymentExpiredEvent extends AbstractPaymentEvent {}