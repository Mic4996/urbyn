<?php

namespace App\Bundles\PaymentBundle\Checkout\Validator;

use App\Bundles\PaymentBundle\Contract\CheckoutValidatorInterface;
use App\Bundles\PaymentBundle\Checkout\CheckoutValidationResult;
use App\Bundles\Core\Contracts\Platform\ShoppingCartInterface;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.checkout_validator')]
class PaymentInfrastructureValidator implements CheckoutValidatorInterface
{
    public static function getPriority(): int { return 100; } // Alta prioridade

    public function validate(ShoppingCartInterface $shoppingCart, ?string $returnUrl = null): CheckoutValidationResult
    {
        $workspace = $shoppingCart->getWorkspace();
        $settings = $workspace->getPaymentMethodSetting();

        // Bloqueio total
        if (!$settings || (!$settings->getEnableOnlinePayment() && !$settings->getEnableCashOnDelivery())) {
            return CheckoutValidationResult::deny(
                'Este estabelecimento ainda não configurou as formas de recebimento. ' .
                'Por favor, tente novamente mais tarde.'
            );
        }

        // Validação de Pagamento Online
        if ($settings->getEnableOnlinePayment()) {
            $preferred = $workspace->getPreferredGateway();
            
            // Se Online está ativo, mas não há gateway definido
            if (!$preferred) {
                return CheckoutValidationResult::deny(
                    'Os pagamentos online estão temporariamente indisponíveis para este local. ' .
                    'Por favor, escolha outra forma de pagamento ou entre em contato com o suporte do estabelecimento.'
                );
            }

            $account = $workspace->getConnectedAccountByGateway($preferred);
            
            // Se o gateway preferencial sumiu ou a conta foi desconectada
            if (!$account) {
                return CheckoutValidationResult::deny(
                    sprintf(
                        'A conexão com o processador de pagamentos (%s) foi interrompida. ' .
                        'O administrador do local precisa reconectar a conta para aceitar pagamentos online.',
                        $preferred->getLabel()
                    )
                );
            }

            // Se a conta existe mas o Token expirou ou falta verificação (isFullyEnabled)
            if (!$account->isFullyEnabled()) {
                return CheckoutValidationResult::deny(
                    sprintf(
                        'Os pagamentos via %s estão em manutenção no momento. ' .
                        'Por favor, tente outra forma de pagamento ou tente novamente em alguns instantes.',
                        $preferred->getLabel()
                    )
                );
            }
        }

        return CheckoutValidationResult::allow();
    }
}