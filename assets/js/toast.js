/**
 * Toast System - Centralizado e Padronizado com o Twig/Symfony
 */
export const Toast = (function () {
    'use strict';

    // Mapeamento de estilos idêntico ao seu partial Twig
    const theme = {
        success: {
            border: 'border-emerald-500',
            text: 'text-emerald-600 dark:text-emerald-400',
            bg_icon: 'bg-emerald-50 dark:bg-emerald-500/10',
            icon: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
        },
        error: {
            border: 'border-rose-500',
            text: 'text-rose-600 dark:text-rose-400',
            bg_icon: 'bg-rose-50 dark:bg-rose-500/10',
            icon: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>'
        },
        warning: {
            border: 'border-amber-500',
            text: 'text-amber-600 dark:text-amber-400',
            bg_icon: 'bg-amber-50 dark:bg-amber-500/10',
            icon: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.34c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" /></svg>'
        },
        info: {
            border: 'border-slate-400',
            text: 'text-slate-600 dark:text-slate-400',
            bg_icon: 'bg-slate-100 dark:bg-slate-500/10',
            icon: '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" /></svg>'
        }
    };

    function getContainer() {
        let container = document.querySelector('.js-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = "js-toast-container fixed top-4 right-4 z-[110] w-full max-w-sm flex flex-col gap-3 pointer-events-none";
            document.body.appendChild(container);
        }
        return container;
    }

    return {
        /**
         * @param {string} message - O texto do toast
         * @param {string} type - success, error, warning, info
         * @param {number} duration - Tempo em ms
         */
        show(message, type = 'info', duration = 5000) {
            const container = getContainer();
            const config = theme[type] || theme.info;

            const toast = document.createElement('div');
            // Usando as mesmas classes do seu template para 100% de paridade visual
            toast.className = `pointer-events-auto flex w-full items-center justify-between rounded-xl border border-slate-200 bg-white/95 p-4 shadow-2xl backdrop-blur-md transition-all duration-500 dark:bg-slate-800/95 dark:border-slate-700 border-l-4 ${config.border} animate-in fade-in slide-in-from-right-4`;
            toast.setAttribute('role', 'alert');

            toast.innerHTML = `
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 min-w-[2.5rem] items-center justify-center rounded-full ${config.bg_icon} ${config.text}">
                        ${config.icon}
                    </div>
                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-100 leading-tight">
                        ${message}
                    </div>
                </div>
                <button type="button" class="ml-4 rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-600 dark:hover:bg-slate-700 dark:hover:text-slate-200 transition-colors js-close-toast">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" class="h-4 w-4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                </button>
            `;

            container.appendChild(toast);

            const dismiss = () => {
                toast.classList.add('opacity-0', 'translate-x-8');
                setTimeout(() => toast.remove(), 500);
            };

            toast.querySelector('.js-close-toast').onclick = dismiss;
            setTimeout(dismiss, duration);
        }
    };
})();