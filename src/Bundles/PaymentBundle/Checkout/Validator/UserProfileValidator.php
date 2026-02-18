<?php

namespace App\Bundles\PaymentBundle\Checkout\Validator;

use App\Bundles\PaymentBundle\Contract\CheckoutValidatorInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

#[AutoconfigureTag('app.checkout_validator')]
class UserProfileValidator implements CheckoutValidatorInterface
{
    public function __construct(
        private readonly UrlGeneratorInterface $urlGenerator
    ) {}
    
    /**
     * Prioridade 90: Roda logo após a infraestrutura (100)
     */
    public static function getPriority(): int { return 90; }

    public function validate(ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult
    {
        $user = $shoppingCart->getUser();

        // Bloqueio de Visitante (Guest)
        if (!$user) {
            $loginUrl = $this->urlGenerator->generate('app_login', [
                'redirect' => $returnUrl
            ]);

            return CheckoutValidationResult::deny(
                'Para finalizar seu pedido, você precisa estar conectado. ' . 
                '<a href="' . $loginUrl . '" class="font-bold underline text-indigo-600">Clique aqui para entrar ou criar sua conta</a>.'
            );
        }
        
        // Perfil Incompleto (Telefone)
        if (empty($user->getPhone())) {
            $profileUrl = $this->urlGenerator->generate('app_user.profile', [
                'redirect' => $returnUrl
            ]);

            return CheckoutValidationResult::deny(
                'Seu número de telefone é obrigatório. ' .
                '<a href="'.$profileUrl.'" class="font-bold underline text-indigo-600">Clique aqui para atualizar seu perfil</a>.'
            );
        }

        // Endereço Base (Exigência para todos os usuários)
        // Mesmo que ele retire, a plataforma quer saber de onde o cliente vem.
        if (!$user->getAddress() || empty($user->getAddress()->getStreet())) {
            $addressUrl = $this->urlGenerator->generate('app_user.address', ['redirect' => $returnUrl]);
            return CheckoutValidationResult::deny(
                'Para prosseguirmos com seu pedido, precisamos da sua localização. ' .
                '<a href="'.$addressUrl.'" class="font-bold underline text-indigo-600">Cadastrar endereço</a>.'
            );
        }

        return CheckoutValidationResult::allow();
    }
}