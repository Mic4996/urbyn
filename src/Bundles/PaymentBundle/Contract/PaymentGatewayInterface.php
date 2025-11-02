<?php

namespace App\Bundles\PaymentBundle\Contract;

/* use App\Entity\PlanPricing;
use App\Bundles\PaymentBundle\DTO\GatewayPlan; */

interface PaymentGatewayInterface
{
    /**
     * Cria um plano de assinatura recorrente no gateway (como Stripe Plan ou Mercado Pago PreApprovalPlan).
     *
     * @param PlanPricing $plan Entidade do plano interno da plataforma.
     * @return GatewayPlan DTO representando o plano criado no gateway.
     */
    //public function createPlan(PlanPricing $plan): GatewayPlan;

    /**
     * Cria uma preferência de pagamento (checkout único / pagamento avulso).
     *
     * @param array  $items             Itens do pagamento (título, quantidade, preço, etc.).
     * @param string $externalReference Referência interna da plataforma (ex: ID do pedido).
     * @param string $successUrl        URL de retorno em caso de sucesso.
     * @param string $failureUrl        URL de retorno em caso de falha/cancelamento.
     * @return array Dados retornados pelo gateway (ex: URLs de checkout, ID da preferência, etc.)
     */
    //public function createPayment(array $items, string $externalReference, string $successUrl, string $failureUrl): array;

    /**
     * Retorna informações de um plano criado no gateway.
     *
     * @param string $planId Identificador do plano no gateway.
     * @return array|null Dados do plano ou null se não encontrado.
     */
    //public function getPlan(string $planId): ?array;
}
