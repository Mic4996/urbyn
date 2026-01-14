<?php

namespace App\Bundles\PaymentBundle\MessageHandler;

use App\Bundles\PaymentBundle\Message\CollectStripeFeesMessage;
use App\Bundles\PaymentBundle\Service\Gateway\Stripe\StripeFeeCollectorService;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

#[AsMessageHandler]
class CollectStripeFeesHandler
{
    public function __construct(
        private StripeFeeCollectorService $feeCollector
    ) {}

    public function __invoke(CollectStripeFeesMessage $message)
    {
        // O Worker executará isso em background
        $this->feeCollector->collectProcessingFees($message->getPaymentIntentId());
    }
}