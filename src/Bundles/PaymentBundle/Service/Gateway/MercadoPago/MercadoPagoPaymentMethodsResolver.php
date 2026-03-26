<?php

namespace App\Bundles\PaymentBundle\Service\Gateway\MercadoPago;

class MercadoPagoPaymentMethodsResolver
{
    /**
     * Retorna a configuração fixa para permitir apenas Cartão de Crédito no Checkout Pro.
     */
    public function resolve(): array
    {
        return [
            // Excluímos métodos específicos (como o PIX)
            'excluded_payment_methods' => [
                ['id' => 'pix']
            ],
            // Excluímos tipos de pagamento (como Boleto/Ticket)
            'excluded_payment_types' => [
                ['id' => 'ticket'],
                ['id' => 'bank_transfer']
            ],
            // Definimos o limite de parcelas
            'installments' => 12,
            // Opcional: define o cartão como aba padrão
            'default_payment_method_id' => null 
        ];
    }
}