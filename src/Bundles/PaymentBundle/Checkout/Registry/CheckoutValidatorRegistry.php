<?php

namespace App\Bundles\PaymentBundle\Checkout\Registry;

use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class CheckoutValidatorRegistry
{
    private array $validators;

    public function __construct(
        #[AutowireIterator(tag:'app.checkout_validator', defaultPriorityMethod: 'getPriority')]
        iterable $validators,
    ){
        // Convertemos para array para garantir que a ordenação seja respeitada
        $this->validators = iterator_to_array($validators);
    }

    public function validateAll(?ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult
    {
        if (!$shoppingCart){
            return CheckoutValidationResult::deny("Carrinho de compras vazio.");
        }

        foreach ($this->validators as $validator) {
            $result = $validator->validate($shoppingCart, $returnUrl);
            
            // Se qualquer validador negar, paramos a corrente e retornamos o erro
            if (!$result->isAllowed()) {
                return $result;
            }
        }

        return CheckoutValidationResult::allow();
    }
}