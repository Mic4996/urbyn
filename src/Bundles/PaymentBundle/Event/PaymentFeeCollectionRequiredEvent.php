<?php

namespace App\Bundles\PaymentBundle\Event;

/**
 * Disparado quando os detalhes financeiros (taxas do gateway) 
 * estão prontos para serem coletados e registrados.
 */
final class PaymentFeeCollectionRequiredEvent extends AbstractPaymentEvent {}