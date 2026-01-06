<?php

namespace App\Bundles\PaymentBundle\Factory;

use App\Bundles\PaymentBundle\Config\MercadoPagoGatewayConfig;
use App\Bundles\PaymentBundle\Entity\MercadoPagoConnectAccount;
use Psr\Log\LoggerInterface;
use MercadoPago\MercadoPagoConfig;

class MercadoPagoConfigFactory
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly MercadoPagoGatewayConfig $config
    ) {}

    /**
     * Inicializa o SDK do Mercado Pago com o token da PLATAFORMA.
     * Use em:
     * - criação de preferências
     * - webhooks
     * - consultas globais
     */
    public function configurePlatform(): void
    {
        $this->configure(
            $this->config->getAccessToken(),
            $this->config->isTestMode(),
            'platform'
        );
    }

    /**
     * Inicializa o SDK do Mercado Pago com o token do VENDEDOR.
     * Use apenas quando a chamada exigir contexto do seller.
     */
    public function configureSeller(MercadoPagoConnectAccount $account): void
    {
        $this->configure(
            $account->getAccessToken(),
            $this->config->isTestMode(),
            'seller',
            $account->getAccountId()
        );
    }

    /**
     * Método interno único (DRY + seguro).
     */
    private function configure(
        string $accessToken,
        bool $testMode,
        string $context,
        ?string $accountId = null
    ): void {
        $this->logger->info('[PaymentBundle] Inicializando Mercado Pago SDK.', [
            'context' => $context,
            'account_id' => $accountId,
            'test_mode' => $testMode,
        ]);

        MercadoPagoConfig::setAccessToken($accessToken);
        MercadoPagoConfig::setRuntimeEnviroment(
            $testMode ? MercadoPagoConfig::LOCAL : MercadoPagoConfig::SERVER
        );
    }

    /**
     * Mantido por compatibilidade.
     * ⚠️ Prefira usar configurePlatform().
     */
    public function create(): void
    {
        $this->configurePlatform();
    }
}
