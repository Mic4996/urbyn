<?php

namespace App\Bundles\PaymentBundle\Config;

use App\Bundles\PaymentBundle\Contract\GatewayConfigInterface;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

/**
 * Registro central de gateways de pagamento.
 * 
 * Permite listar, buscar e filtrar gateways configurados dinamicamente.
 * 
 * O autowiring detecta automaticamente todas as classes que implementam
 * {@see GatewayConfigInterface}.
 */
class PaymentGatewayRegistry
{
    /**
     * @var array<GatewayConfigInterface>
     */
    private array $gatewaysMap = [];

    /**
     * @param iterable<GatewayConfigInterface> $gateways
     */
    public function __construct(
        #[AutowireIterator(tag: 'app.gateway_config')]
        private iterable $gateways)
    {
        foreach ($gateways as $gateway) {
            $this->gatewaysMap[$gateway->getGateway()->value] = $gateway;
        }
    }

    /**
     * Retorna todos os gateways (ativos ou não)
     *
     * @return GatewayConfigInterface[]
     */
    public function all(): array
    {
        return $this->gatewaysMap;
    }

    /**
     * Retorna apenas os gateways habilitados
     *
     * @return GatewayConfigInterface[]
     */
    public function getEnabledGateways(): array
    {
        return array_filter($this->gatewaysMap, fn ($g) => $g->isEnabled());
    }

    /**
     * Obtém a configuração de um gateway específico
     */
    public function get(string $name): ?GatewayConfigInterface
    {
        return $this->gatewaysMap[$name] ?? null;
    }

    /**
     * Verifica se um gateway está registrado
     */
    public function has(string $name): bool
    {
        return isset($this->gatewaysMap[$name]);
    }
}
