<?php

namespace App\Bundles\PaymentBundle\Refund\Registry;

use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Bundles\PaymentBundle\Refund\Registry\PaymentRefundInterface;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class PaymentRefundRegistry
{
    /**
     * @var iterable<PaymentRefundInterface>
     */
    private iterable $refunders;

    public function __construct(
        #[AutowireIterator('app.payment_refunder')] iterable $refunders
    ) {
        $this->refunders = $refunders;
    }

    /**
     * Localiza o refunder específico para o gateway informado.
     */
    public function getRefunder(Gateway $gateway): PaymentRefundInterface
    {
        foreach ($this->refunders as $refunder) {
            if ($refunder->supports($gateway)) {
                return $refunder;
            }
        }

        throw new InvalidArgumentException(sprintf(
            'Nenhum motor de estorno encontrado para o gateway: %s',
            $gateway->value
        ));
    }
}