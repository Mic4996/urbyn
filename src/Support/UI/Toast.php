<?php

namespace App\Support\UI;

/**
 * Define tipos de Toast e suas classes Tailwind CSS correspondentes.
 */
final class Toast
{
    public const SUCCESS = 'success';
    public const ERROR = 'error';
    public const WARNING = 'warning';
    public const INFO = 'info';

    /**
     * Retorna as classes Tailwind CSS para o fundo de um Toast.
     */
    public static function getBgClass(string $type): string
    {
        return match ($type) {
            self::SUCCESS => 'bg-green-500',
            self::ERROR => 'bg-red-500',
            self::WARNING => 'bg-yellow-500',
            self::INFO => 'bg-blue-500',
            default => 'bg-gray-500',
        };
    }

    /**
     * Retorna as classes Tailwind CSS para o texto de um Toast.
     */
    public static function getTextClass(string $type): string
    {
        return 'text-white'; // Geralmente o texto de toasts é branco
    }
}
