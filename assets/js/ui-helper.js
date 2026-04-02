/**
 * UIHelper - Utilitários de Interface para o Projeto
 * Encapsula Clipboard, Feedbacks Visuais e Manipulação de DOM Comum.
 */
const UIHelper = (function () {
    'use strict';

    const config = {
        selectors: {
            copyBtn: '[data-copy]',
            iconContainer: '.js-copy-icon-container'
        },
        icons: {
            check: `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check animate-in zoom-in duration-200"><path d="M20 6 9 17l-5-5"/></svg>`
        }
    };

    // --- MÓDULOS INTERNOS ---

    const clipboard = {
        async copy(text) {
            if (!navigator.clipboard || !window.isSecureContext) return false;
            try {
                await navigator.clipboard.writeText(text);
                return true;
            } catch (err) {
                return false;
            }
        },

        async handleAction(e) {
            const btn = e.currentTarget;
            const text = btn.getAttribute('data-copy');
            if (!text) return;

            const success = await this.copy(text);
            if (success) {
                feedback.toggle(btn, true);
                setTimeout(() => feedback.toggle(btn, false), 2000);
            }
        }
    };

    const feedback = {
        toggle(btn, isSuccess) {
            const container = btn.querySelector(config.selectors.iconContainer);
            if (!container) return;

            if (isSuccess) {
                // Cache do estado original
                if (!btn.dataset.originalHtml) {
                    btn.dataset.originalHtml = container.innerHTML;
                }

                // Estilo Urbyn: Zinc -> Emerald
                btn.classList.add('text-emerald-600', 'dark:text-emerald-400');
                btn.classList.remove('text-zinc-500', 'dark:text-zinc-400');
                
                container.innerHTML = config.icons.check;
                btn.style.pointerEvents = 'none';
            } else {
                // Restauração
                if (btn.dataset.originalHtml) {
                    container.innerHTML = btn.dataset.originalHtml;
                }

                btn.classList.remove('text-emerald-600', 'dark:text-emerald-400');
                btn.classList.add('text-zinc-500', 'dark:text-zinc-400');
                btn.style.pointerEvents = 'auto';
            }
        }
    };

    // --- API PÚBLICA ---

    return {
        init: function () {
            // Inicializa todos os botões de cópia que ainda não foram marcados
            const copyButtons = document.querySelectorAll(`${config.selectors.copyBtn}:not([data-ui-init])`);
            
            copyButtons.forEach(btn => {
                btn.addEventListener('click', (e) => clipboard.handleAction(e));
                btn.setAttribute('data-ui-init', 'true');
            });
        },

        // Permite chamar manualmente se necessário (ex: após carregar um modal via AJAX)
        reinit: function () {
            this.init();
        }
    };

})();

export default UIHelper;