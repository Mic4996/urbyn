<?php

namespace App\Bundles\PaymentBundle\Contract;

use App\Bundles\PaymentBundle\DTO\ConnectedAccountDTO;
use App\Bundles\PaymentBundle\Enum\ConnectedAccountStatus;

interface ConnectedAccountStatusInterface
{
    /**
     * Retorna o status lógico da conta conectada (enabled, pending, disabled, etc.)
     */
    public function getStatus(): ConnectedAccountStatus;

    /**
     * Indica se a conta está conectada e funcional
     */
    public function isConnected(): bool;

    /**
     * Indica se a conta está pendente de finalização de conexão (OAuth incompleto)
     */
    public function isPending(): bool;

    /**
     * Indica se a conta foi revogada, expirada ou desativada
     */
    public function isDisabled(): bool;

    /**
     * Indica se a conta não está conectada (não existe registro ou token)
     */
    public function isNotConnected(): bool;

    /**
     * Converte a entidade para o DTO genérico
     */
    public function toDTO(): ConnectedAccountDTO;
}
