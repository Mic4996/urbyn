<?php

namespace App\Bundles\PaymentBundle\Event;

/**
 * Disparado quando o pagamento é confirmado (PAID) pelo gateway.
 */
final class PaymentApprovedEvent extends AbstractPaymentEvent {}