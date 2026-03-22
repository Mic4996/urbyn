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
                'Autenticação Necessária. ' . 
                '<a href="' . $loginUrl . '" class="font-black border-b border-current">Entre ou crie sua conta</a> para finalizar o pedido.'
            );
        }
        
        // Perfil Incompleto (Telefone)
        if (empty($user->getPhone())) {
            $profileUrl = $this->urlGenerator->generate('app_user.profile', [
                'redirect' => $returnUrl
            ]);

            return CheckoutValidationResult::deny(
                'Seu número de contato é essencial para finalizar o pedido. ' .
                '<a href="'.$profileUrl.'" class="font-black border-b border-current">Atualize seu perfil aqui</a>.'
            );
        } else if ($user->getPhoneStatus()->isPending()) {

            $profileUrl = $this->urlGenerator->generate('app_user.profile', [
                'redirect' => $returnUrl
            ]);

            return CheckoutValidationResult::deny(
                'Seu WhatsApp ainda não foi verificado. ' .
                '<a href="'.$profileUrl.'" class="font-black border-b border-current">Verifique seu número</a> para continuar.'
            );
        }
        

        // Endereço Base (Exigência para todos os usuários)
        // Mesmo que ele retire, a plataforma quer saber de onde o cliente vem.
        if (!$user->getAddress() || empty($user->getAddress()->getStreet())) {
            $addressUrl = $this->urlGenerator->generate('app_user.address', ['redirect' => $returnUrl]);
            return CheckoutValidationResult::deny(
                'Precisamos da sua localização para validar a logística. ' .
                '<a href="'.$addressUrl.'" class="font-black border-b border-current">Cadastre seu endereço</a>.'
            );
        }

        return CheckoutValidationResult::allow();
    }
}