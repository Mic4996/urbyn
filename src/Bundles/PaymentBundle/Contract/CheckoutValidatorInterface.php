<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;

interface CheckoutValidatorInterface
{
    /**
     * Define a prioridade (validar Core antes de validar Plugin)
     */
    public static function getPriority(): int;

    /**
     * @param ShoppingCartInterface
     * @param string|null $returnUrl A URL para onde o usuário deve voltar após corrigir um erro
     */
    public function validate(ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult;
}