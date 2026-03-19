<?php

namespace App\Support\UI;

/**
 * Define classes Tailwind CSS para elementos de formulário e botões,
 * garantindo consistência visual em todo o site.
 */
class TailwindForms
{
/*     public const INPUT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-1.5 text-slate-700 placeholder-slate-400 transition-all focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:text-slate-300 dark:border-slate-700 disabled:opacity-50 disabled:cursor-not-allowed';
    public const INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500 dark:border-red-500';
    public const MINI_INPUT_BASE_CLASSES = 'w-full text-center text-[10px] uppercase font-bold tracking-tight rounded-lg border border-slate-200 bg-white/80 px-2 py-1 text-slate-600 transition-all focus:bg-white dark:focus:bg-slate-900 focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:bg-slate-900/50 dark:border-slate-700 dark:text-slate-300';
    public const MINI_INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500'; */
    // Classes base para INPUTS (Urbyn Style)
    //public const INPUT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-zinc-200 bg-transparent px-3 py-1.5 text-zinc-900 placeholder-zinc-400 transition-all focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:text-zinc-100 dark:border-zinc-800 dark:focus:border-zinc-500 dark:focus:ring-zinc-500/20 disabled:opacity-50 disabled:cursor-not-allowed';
    
    // INPUTS e TEXTAREAS
    public const INPUT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-zinc-200 bg-transparent px-3 py-1.5 text-zinc-900 placeholder-zinc-400 transition-all focus:border-slate-500 focus:ring focus:ring-slate-500/10 focus:outline-none dark:text-slate-100 dark:border-slate-700 dark:bg-slate-800/50 dark:focus:border-slate-400 disabled:opacity-50 disabled:cursor-not-allowed';
        
    // Erros em Inputs (Vermelho Urbyn: menos "alerta" e mais "sofisticação")
    public const INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500/50 dark:focus:border-red-400';

    // Mini Inputs (Estilo Terminal/Dashboard)
    public const MINI_INPUT_BASE_CLASSES = 'w-full text-center text-[10px] uppercase font-bold tracking-tight rounded-lg border border-zinc-200 bg-white/80 px-2 py-1 text-zinc-600 transition-all focus:bg-white dark:focus:bg-zinc-900 focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:bg-zinc-950/50 dark:border-zinc-800 dark:text-zinc-300 dark:focus:border-zinc-500';

    // Erros em Mini Inputs
    public const MINI_INPUT_ERROR_CLASSES = 'border-red-500 focus:border-red-500 focus:ring-red-500/20 dark:border-red-500';
    
/*     public const MINI_INPUT_SLOT_CLASSES = 'w-full h-10 text-center uppercase font-black text-sm rounded-xl border border-slate-200 bg-white shadow-sm text-slate-700 transition-all focus:bg-white focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:bg-slate-900/50 dark:border-slate-700 dark:focus:bg-slate-900 dark:text-slate-200';
    public const TEXTAREA_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-2 text-slate-700 placeholder-slate-400 transition-all focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:text-slate-300 dark:border-slate-700 min-h-[120px] disabled:opacity-50 disabled:cursor-not-allowed';
    public const SELECT_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-slate-200 bg-transparent px-3 py-1.5 text-slate-700 transition-all focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:text-slate-300 dark:border-slate-700 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';
    public const LABEL_BASE_CLASSES = 'block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1'; */

    // Mini Input Slot (Campos de Verificação/Código)
    public const MINI_INPUT_SLOT_CLASSES = 'w-full h-10 text-center uppercase font-black text-sm rounded-xl border border-zinc-200 bg-white shadow-sm text-zinc-700 transition-all focus:bg-white focus:border-zinc-900 focus:ring focus:ring-zinc-900/10 focus:outline-none dark:bg-zinc-950/50 dark:border-zinc-800 dark:focus:bg-zinc-900 dark:text-zinc-200';

    // Textarea (Grandes áreas de texto)
    public const TEXTAREA_BASE_CLASSES = 'block w-full shadow-sm rounded-md sm:text-sm sm:leading-6 border border-zinc-200 bg-transparent px-3 py-1.5 text-zinc-900 placeholder-zinc-400 transition-all focus:border-slate-500 focus:ring focus:ring-slate-500/10 focus:outline-none dark:text-slate-100 dark:border-slate-700 dark:bg-slate-800/50 dark:focus:border-slate-400 disabled:opacity-50 disabled:cursor-not-allowed';

    // SELECT (Dropdown) - Agora com o tom Slate Profundo
    public const SELECT_BASE_CLASSES = 'block w-full px-3 py-1.5 shadow-sm rounded-md sm:text-sm sm:leading-6 border border-zinc-200 bg-white text-zinc-900 transition-all focus:border-slate-500 focus:ring focus:ring-slate-500/10 focus:outline-none dark:bg-slate-800 dark:text-slate-100 dark:border-slate-700 dark:focus:border-slate-500 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer';

    // Labels (Rótulos de campos)
    public const LABEL_BASE_CLASSES = 'block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1';

/*     // Classes base para TEXTOS DE AJUDA (form-text)
    public const HELP_TEXT_BASE_CLASSES = 'mt-2 text-xs text-gray-400 dark:text-gray-600';

    // Classes base para BOTÕES PRIMÁRIOS (Cor Índigo)
    public const BUTTON_PRIMARY_BASE_CLASSES = 'bg-zinc-900 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 hover:bg-black inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES SECUNDÁRIOS (Cor Cinza/Branco)
    public const BUTTON_SECONDARY_BASE_CLASSES = 'inline-flex items-center px-6 py-2 cursor-pointer border border-gray-300 text-sm font-semibold rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-900 duration-200 dark:bg-slate-700 dark:text-gray-300 dark:border-slate-600 dark:hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES DE PERIGO/DESTRUTIVOS (Cor Vermelha)
    public const BUTTON_DANGER_BASE_CLASSES = 'bg-red-600 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 hover:bg-red-700 inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white disabled:opacity-50 disabled:cursor-not-allowed transition-all';

    // Classes para BOTÕES DE ÍCONE (menores, arredondados)
    public const BUTTON_ICON_BASE_CLASSES = 'inline-flex items-center p-2 border border-transparent rounded-full shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 transition-colors duration-200';

    // Classes para BADGES (Status, etc.)
    public const BADGE_BASE_CLASSES = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ml-1'; */
    // Classes base para TEXTOS DE AJUDA (form-text)
    // Urbyn: Legibilidade aumentada no Dark
    public const HELP_TEXT_BASE_CLASSES = 'mt-2 text-xs text-zinc-500 dark:text-zinc-400';

    // Classes base para BOTÕES PRIMÁRIOS
    // Urbyn: No Dark, ele inverte para um Off-White/Branco para destaque máximo
    public const BUTTON_PRIMARY_BASE_CLASSES = 'bg-zinc-900 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 hover:bg-black inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white dark:bg-slate-100 dark:text-slate-900 dark:hover:bg-white disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES SECUNDÁRIOS
    // Urbyn: Removemos Slate e Gray. No Dark, vira um cinza profundo metálico
    //public const BUTTON_SECONDARY_BASE_CLASSES = 'inline-flex items-center px-6 py-2 cursor-pointer border border-zinc-300 text-sm font-semibold rounded-md shadow-sm text-zinc-700 bg-white hover:bg-zinc-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-900 duration-200 dark:bg-zinc-800 dark:text-zinc-200 dark:border-zinc-700 dark:hover:bg-zinc-700 disabled:opacity-50 disabled:cursor-not-allowed';
   public const BUTTON_SECONDARY_BASE_CLASSES = 'inline-flex items-center px-6 py-2 cursor-pointer border border-gray-300 text-sm font-semibold rounded-md shadow-sm text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-zinc-900 duration-200 dark:bg-slate-700 dark:text-gray-300 dark:border-slate-600 dark:hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed';

    // Classes base para BOTÕES DE PERIGO (Red)
    // Urbyn: Vermelho mais saturado no escuro para aviso claro
    public const BUTTON_DANGER_BASE_CLASSES = 'bg-red-600 border border-transparent cursor-pointer duration-200 focus:outline-none focus:ring-2 focus:ring-red-500 focus:ring-offset-2 hover:bg-red-700 inline-flex items-center px-6 py-2 rounded-lg shadow-sm text-sm font-semibold text-white dark:bg-red-700 dark:hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed transition-all';

    // Classes para BOTÕES DE ÍCONE
    // Urbyn: Foco neutralizado com Zinc
    public const BUTTON_ICON_BASE_CLASSES = 'inline-flex items-center p-2 border border-transparent rounded-full shadow-sm focus:outline-none focus:ring-2 focus:ring-zinc-900 focus:ring-offset-2 transition-colors duration-200 dark:text-zinc-400 dark:hover:text-zinc-100';

    // Classes para BADGES
    // Urbyn: Neutro por padrão, mas visível
    public const BADGE_BASE_CLASSES = 'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ml-1 bg-zinc-100 text-zinc-800 dark:bg-zinc-800 dark:text-zinc-200';
    
    /**
     * ALERT BUTTONS
     * Ajustado para usar Slate e evitar o preto puro no Dark Mode.
     */
    public const ALERT_BUTTON_PRIMARY_CLASSES = 'text-[12px] font-bold text-slate-900 hover:text-slate-700 underline flex items-center gap-1 transition-colors dark:text-slate-200 dark:hover:text-white';

    public const ALERT_BUTTON_SECONDARY_CLASSES = 'text-[12px] cursor-pointer font-bold text-zinc-900 hover:text-zinc-700 underline flex items-center gap-1 transition-colors dark:text-zinc-200 dark:hover:text-white';

    public const ALERT_BUTTON_DANGER_CLASSES = 'text-[12px] font-bold text-rose-600 hover:text-rose-700 underline flex items-center gap-1 transition-colors dark:text-rose-400 dark:hover:text-rose-300';
     
    // Classes para o CONTAINER do Radio Card (O card que envolve o input)
    // Mudança: rounded-xl mantido, trocado zinc por slate no dark e ring mais suave.
    public const RADIO_CARD_CONTAINER_CLASSES = 'flex items-center p-4 rounded-xl border border-slate-200 bg-white cursor-pointer transition-all hover:border-slate-400 has-[:checked]:border-slate-900 has-[:checked]:ring-1 has-[:checked]:ring-slate-900/10 dark:bg-slate-800/50 dark:border-slate-700 dark:hover:border-slate-500 dark:has-[:checked]:border-slate-400 dark:has-[:checked]:ring-white/5';

    // Classes para o INPUT RADIO em si (A bolinha)
    public const RADIO_INPUT_CLASSES = 'size-4 text-slate-900 border-slate-300 focus:ring-slate-900 focus:ring-offset-white dark:text-slate-200 dark:border-slate-500 dark:bg-slate-700 dark:focus:ring-slate-400 dark:focus:ring-offset-slate-900';

    // Classes para o TEXTO dentro do Radio Card
    public const RADIO_CARD_LABEL_CLASSES = 'ml-3 block text-sm font-semibold text-slate-700 dark:text-slate-200';

    /**
     * Combina classes base com classes adicionais.
     */
    public static function combineClasses(string $baseClasses, ?string $additionalClasses = null): string
    {
        return trim($baseClasses . ' ' . $additionalClasses);
    }
}
