<?php

namespace App\Bundles\PaymentBundle\Checkout\Validator;

use App\Bundles\PaymentBundle\Contract\CheckoutValidatorInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.checkout_validator')]
class PaymentInfrastructureValidator implements CheckoutValidatorInterface
{
    public static function getPriority(): int { return 100; }

    public function validate(ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult
    {
        $workspace = $shoppingCart->getWorkspace();
        $settings = $workspace->getPaymentMethods();

        // Bloqueio por ausência de configuração
        if (!$settings) {
            return CheckoutValidationResult::deny(
                'Pagamento Indisponível. O estabelecimento ainda não definiu os métodos de recebimento.'
            );
        }

        // Verificamos se existe QUALQUER método local/entrega ativo
        $hasLocalActive = $settings->isAcceptCash() || 
                          $settings->isAcceptCardOnDelivery() || 
                          $settings->isAcceptPixOnDelivery() ||
                          $settings->isAcceptStoreCredit();

        // Verificamos se existe QUALQUER método online com infraestrutura válida
        $hasValidOnline = $this->hasAtLeastOneValidOnlineMethod($workspace, $settings);

        // Se não tem nada (nem online válido, nem local ativo), barra o checkout
        if (!$hasLocalActive && !$hasValidOnline) {
            return CheckoutValidationResult::deny(
                'Não há métodos de pagamento operacionais no momento. Por favor, tente novamente em instantes.'
            );
        }

        return CheckoutValidationResult::allow();
    }

    /**
     * Valida se existe pelo menos um método online (Pix, Cartão ou Boleto)
     * que esteja habilitado E com a conta do Gateway devidamente conectada.
     */
    private function hasAtLeastOneValidOnlineMethod($workspace, $settings): bool
    {
        // Mapeamos os métodos e seus respectivos gateways configurados
        $onlineChecks = [
            ['enabled' => $settings->isPixOnlineEnabled(), 'gateway' => $settings->getPixOnlineGateway()],
            ['enabled' => $settings->isCardOnlineEnabled(), 'gateway' => $settings->getCardOnlineGateway()],
            ['enabled' => $settings->isTicketOnlineEnabled(), 'gateway' => $settings->getTicketOnlineGateway()],
        ];

        foreach ($onlineChecks as $check) {
            if ($check['enabled'] && $check['gateway']) {
                $account = $workspace->getConnectedAccountByGateway($check['gateway']);
                
                // Se o método está on e a conta do gateway está ativa, temos infraestrutura
                if ($account && $account->getStatus()->isFullyActive()) {
                    return true;
                }
            }
        }

        return false;
    }
}