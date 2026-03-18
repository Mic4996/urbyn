<?php

namespace App\Support\UI;

/**
 * Define classes Tailwind CSS para elementos de formulário e botões,
 * garantindo consistência visual em todo o site.
 */
class TailwindForms
{
    public const INPUT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-1.5 text-slate-700 placeholder-slate-400 transition-all focus:border-indigo-500 focus:ring focus:ring-indigo-500/20 focus:outline-none dark:text-slate-300 dark:border-slate-700 disabled:opacity-50 disabled:cursor-not-allowed';
    public const INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500 dark:border-red-500';
    public const MINI_INPUT_BASE_CLASSES = 'w-full text-center text-[10px] uppercase font-bold tracking-tight rounded-lg border border-slate-200 bg-white/80 px-2 py-1 text-slate-600 transition-all focus:bg-white dark:focus:bg-slate-900 focus:border-indigo-500 focus:ring focus:ring-indigo-500/20 focus:outline-none dark:bg-slate-900/50 dark:border-slate-700 dark:text-slate-300';
    public const MINI_INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500';
    /**
     * MINI INPUT SLOT
     * Foco em aparência de "Card" com altura fixa e sombra sutil.
     */
    public const MINI_INPUT_SLOT_CLASSES = 'w-full h-10 text-center uppercase font-black text-sm rounded-xl border border-slate-200 bg-white shadow-sm text-slate-700 transition-all focus:bg-white focus:border-indigo-500 focus:ring focus:ring-indigo-500/20 focus:outline-none dark:bg-slate-900/50 dark:border-slate-700 dark:focus:bg-slate-900 dark:text-slate-200';
    public const TEXTAREA_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-2 text-slate-700 placeholder-slate-400 transition-all focus:border-indigo-500 focus:ring focus:ring-indigo-500/20 focus:outline-none dark:text-slate-300 dark:border-slate-700 min-h-[120px] disabled:opacity-50 disabled:cursor-not-allowed';
    public const SELECT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-1.5 text-slate-700 transition-all focus:border-indigo-500 focus:ring focus:ring-indigo-500/20 focus:outline-none dark:text-slate-300 dark:border-slate-700 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';
    public const LABEL_BASE_CLASSES = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1';

    // Classes base para TEXTOS DE AJUDA (form-text)
    public const HELP_TEXT_BASE_CLASSES = 'mt-2 text-xs text-gray-400 dark:text-gray-600';

    // Classes base para BOTÕES PRIMÁRIOS (Cor Índigo)
    public const BUTTON_PRIMARY_BASE_CLASSES = 'bg-indigo-600 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 hover:bg-indigo-700 inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES SECUNDÁRIOS (Cor Cinza/Branco)
    public const BUTTON_SECONDARY_BASE_CLASSES = 'inline-flex items-center px-6 py-2 cursor-pointer border border-gray-300 text-sm font-semibold rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 duration-200 dark:bg-slate-700 dark:text-gray-300 dark:border-slate-600 dark:hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES DE PERIGO/DESTRUTIVOS (Cor Vermelha)
    public const BUTTON_DANGER_BASE_CLASSES = 'bg-red-600 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 hover:bg-red-700 inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white disabled:opacity-50 disabled:cursor-not-allowed transition-all';

    // Classes para BOTÕES DE ÍCONE (menores, arredondados)
    public const BUTTON_ICON_BASE_CLASSES = 'inline-flex items-center p-2 border border-transparent rounded-full shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors duration-200';

    // Classes para BADGES (Status, etc.)
    public const BADGE_BASE_CLASSES = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ml-1';

    /**
     * ALERT BUTTONS
     * Estilização semântica para ações dentro de banners e alertas.
     */
    public const ALERT_BUTTON_PRIMARY_CLASSES = 'text-[12px] font-bold text-indigo-600 hover:text-indigo-700 underline flex items-center gap-1 transition-colors dark:text-indigo-400 dark:hover:text-indigo-300';

    public const ALERT_BUTTON_SECONDARY_CLASSES = 'inline-flex items-center gap-2 px-3 py-1.5 bg-slate-50 text-slate-700 hover:bg-slate-100 border border-slate-200 rounded-md text-[11px] font-bold transition-colors dark:bg-zinc-800 dark:text-slate-300 dark:border-slate-700';

    public const ALERT_BUTTON_DANGER_CLASSES = 'text-[12px] font-bold text-red-600 hover:text-red-700 underline flex items-center gap-1 transition-colors dark:text-red-400 dark:hover:text-red-300';
     
    // Classes para o CONTAINER do Radio Card (O card que envolve o input)
    public const RADIO_CARD_CONTAINER_CLASSES = 'flex items-center p-4 rounded-xl border border-slate-200 bg-white cursor-pointer transition-all hover:border-indigo-500 has-[:checked]:border-indigo-600 has-[:checked]:ring-1 has-[:checked]:ring-indigo-600/20 dark:bg-zinc-950 dark:border-slate-700 dark:hover:border-indigo-400';

    // Classes para o INPUT RADIO em si (A bolinha)
    public const RADIO_INPUT_CLASSES = 'size-4 text-indigo-600 border-slate-300 focus:ring-indigo-500 focus:ring-offset-white dark:border-slate-600 dark:bg-zinc-900 dark:focus:ring-offset-zinc-950';

    // Classes para o TEXTO dentro do Radio Card
    public const RADIO_CARD_LABEL_CLASSES = 'ml-3 block text-sm font-medium text-slate-700 dark:text-slate-300';

    /**
     * Combina classes base com classes adicionais.
     */
    public static function combineClasses(string $baseClasses, ?string $additionalClasses = null): string
    {
        return trim($baseClasses . ' ' . $additionalClasses);
    }
}
