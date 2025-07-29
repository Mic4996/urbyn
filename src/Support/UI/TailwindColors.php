<?php

namespace App\Support\UI;

/**
 * Define classes Tailwind CSS para cores de texto, fundo e botões.
 * Ajustado para a paleta de cores do projeto Urbyn, com fundos mais fortes.
 */
class TailwindColors
{
    // Cores de Texto (text-*) - Mantidas como estão, pois já são boas para contraste
    public const TEXT_PRIMARY = 'text-indigo-600 dark:text-indigo-400';
    public const TEXT_SECONDARY = 'text-gray-600 dark:text-gray-400';
    public const TEXT_SUCCESS = 'text-green-800 dark:text-green-300';
    public const TEXT_DANGER = 'text-red-800 dark:text-red-300';
    public const TEXT_WARNING = 'text-yellow-800 dark:text-yellow-300';
    public const TEXT_INFO = 'text-blue-800 dark:text-blue-300';
    public const TEXT_LIGHT = 'text-gray-300 dark:text-gray-600';
    public const TEXT_DARK = 'text-gray-900 dark:text-gray-100';
    public const TEXT_MUTED = 'text-gray-500 dark:text-gray-400';
    public const TEXT_WHITE = 'text-white';
    public const TEXT_BODY = 'text-gray-700 dark:text-gray-300';

    // Cores de Fundo (bg-*) - APRIMORADAS PARA MAIOR CONTRASTE EM FUNDO BRANCO
    public const BG_PRIMARY = 'bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-700 dark:hover:bg-indigo-800'; // Mantido forte
    public const BG_SECONDARY = 'bg-gray-400 hover:bg-gray-500 dark:bg-slate-700 dark:hover:bg-slate-600'; // Mais escuro
    public const BG_SUCCESS = 'bg-green-500 hover:bg-green-600 dark:bg-green-800 dark:hover:bg-green-700';   // Mais forte
    public const BG_DANGER = 'bg-red-500 hover:bg-red-600 dark:bg-red-800 dark:hover:bg-red-700';       // Mais forte
    public const BG_WARNING = 'bg-yellow-400 hover:bg-yellow-500 dark:bg-yellow-700 dark:hover:bg-yellow-600'; // Mais forte
    public const BG_INFO = 'bg-blue-500 hover:bg-blue-600 dark:bg-blue-800 dark:hover:bg-blue-700';       // Mais forte
    public const BG_LIGHT = 'bg-gray-200 dark:bg-gray-800';      // Um pouco mais visível
    public const BG_DARK = 'bg-gray-900 hover:bg-gray-800 dark:bg-gray-700 dark:hover:bg-gray-600';      // Já era forte
    public const BG_WHITE = 'bg-white';                           // Branco
    public const BG_TRANSPARENT = 'bg-transparent';               // Transparente

    // Classes de Botão (para o estilo completo do botão, não apenas cor)
    public const BTN_PRIMARY_BG = 'bg-indigo-600 hover:bg-indigo-700 focus:ring-indigo-500 dark:bg-indigo-700 dark:hover:bg-indigo-800 dark:focus:ring-indigo-600';
    public const BTN_SECONDARY_BG = 'bg-gray-400 hover:bg-gray-500 focus:ring-gray-500 dark:bg-slate-700 dark:hover:bg-slate-600 dark:focus:ring-slate-600'; // Ajustado
    public const BTN_INFO_BG = 'bg-blue-500 hover:bg-blue-600 focus:ring-blue-500 dark:bg-blue-800 dark:hover:bg-blue-700'; // Ajustado
    public const BTN_DANGER_BG = 'bg-red-500 hover:bg-red-600 focus:ring-red-500 dark:bg-red-800 dark:hover:bg-red-700'; // Ajustado
    public const BTN_LINK_TEXT = 'text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-200';
    public const BTN_OUTLINE_PRIMARY_BORDER = 'border-indigo-600 text-indigo-600 hover:bg-indigo-50 dark:hover:bg-indigo-900 focus:ring-indigo-500';
}
