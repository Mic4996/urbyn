<?php

namespace App\Bundles\Core\Enum\Order;

enum AdjustmentType: string
{
    case ADD = 'add';
    case SUBTRACT = 'subtract';

    /**
     * Retorna o label amigável para o formulário
     */
    public function getLabel(): string
    {
        return match ($this) {
            self::ADD => 'Adicionar valor',
            self::SUBTRACT => 'Descontar valor',
        };
    }

    /**
     * Retorna o ícone sugerido para cada ação
     */
    public function getIcon(): string
    {
        return match ($this) {
            self::ADD => 'lucide:plus-circle',
            self::SUBTRACT => 'lucide:minus-circle',
        };
    }

    /**
     * Retorna a cor base (Tailwind) para o UI
     */
    public function getColorClass(): string
    {
        return match ($this) {
            self::ADD => 'emerald',
            self::SUBTRACT => 'rose',
        };
    }

    /**
     * Helper para saber se deve negativar o valor no cálculo
     */
    public function getMultiplier(): int
    {
        return match ($this) {
            self::ADD => 1,
            self::SUBTRACT => -1,
        };
    }
}