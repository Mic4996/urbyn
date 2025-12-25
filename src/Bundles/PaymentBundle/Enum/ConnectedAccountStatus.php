<?php

namespace App\Bundles\PaymentBundle\Enum;

enum ConnectedAccountStatus: string
{
    case NOT_CONNECTED = 'not_connected';
    case PENDING = 'pending';
    case REQUIRES_PIN = 'requires_pin';
    case DISABLED = 'disabled';
    case ENABLED = 'enabled';

    public function label(): string
    {
        return match ($this) {
            self::NOT_CONNECTED => 'Não Conectado',
            self::PENDING => 'Pendente',
            self::REQUIRES_PIN => 'Configurar PIN',
            self::DISABLED => 'Desativado',
            self::ENABLED => 'Ativo',
        };
    }

    public function colorClass(): string
    {
        return match ($this) {
            self::NOT_CONNECTED => 'text-gray-500',
            self::PENDING => 'text-orange-500',
            self::REQUIRES_PIN => 'text-purple-600',
            self::DISABLED => 'text-yellow-500',
            self::ENABLED => 'text-green-600',
        };
    }

    public function isConnected(): bool
    {
        return $this === self::ENABLED;
    }

    public function isPending(): bool
    {
        return $this === self::PENDING;
    }

    public function isRequiresPin(): bool
    {
        return $this === self::REQUIRES_PIN;
    }

    public function isDisabled(): bool
    {
        return $this === self::DISABLED;
    }

    public function isNotConnected(): bool
    {
        return $this === self::NOT_CONNECTED;
    }

    // Método extra para saber se a conta está ativa E com PIN configurado
    public function isFullyActive(): bool
    {
        return $this === self::ENABLED;
    }
}
