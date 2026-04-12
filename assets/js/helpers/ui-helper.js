/**
 * UIHelper - Utilitários de Interface para o Projeto
 * Encapsula Clipboard, Feedbacks Visuais e Manipulação de DOM Comum.
 */
const UIHelper = (function () {
    'use strict';

    const config = {
        selectors: {
            copyBtn: '[data-copy]',
            iconContainer: '.js-copy-icon-container',
            stopProp: '[data-stop-propagation]'
        },
        icons: {
            check: `<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-check animate-in zoom-in duration-200"><path d="M20 6 9 17l-5-5"/></svg>`
        }
    };

    // --- MÓDULOS INTERNOS ---

    const events = {
        /**
         * Gerencia a interrupção de propagação de cliques.
         * Útil para manter dropdowns abertos durante interações complexas.
         */
        initStopPropagation() {
            // Usamos delegação no document para que funcione com modais e conteúdos AJAX
            document.addEventListener('click', (e) => {
                const target = e.target.closest(config.selectors.stopProp);
                
                if (target) {
                    // Se o clique vier de um submit, permitimos a propagação para o form disparar
                    const isSubmit = e.target.closest('button[type="submit"]');
                    if (!isSubmit) {
                        e.stopPropagation();
                    }
                }
            }, true); // 'true' para fase de captura: intercepta antes do componente pai
        }
    };

    const favorites = {
        toggle: async function (btn) {
            if (btn.disabled) return;
            
            const url = btn.dataset.fatchUrl;
            const shouldRemove = btn.dataset.removeOnUnfavorite === 'true';

            btn.disabled = true;

            try {
                const response = await fetch(url, {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                
                if (response.status === 401) {
                    const currentUrl = encodeURIComponent(window.location.pathname + window.location.search);
                    window.location.href = `/app-login?redirect=${currentUrl}`;
                    return;
                }

                if (response.ok) {
                    const data = await response.json();
                    
                    // Se for para remover o item da lista (Painel do Usuário)
                    if (shouldRemove && !data.isFavorited) {
                        const item = btn.closest('[data-favorite-item]');
                        if (item) {
                            item.style.transition = 'all 0.4s cubic-bezier(0.4, 0, 0.2, 1)';
                            item.style.opacity = '0';
                            item.style.transform = 'scale(0.95) translateY(10px)';
                            
                            setTimeout(() => {
                                item.remove();
                                this.checkEmptyState();
                            }, 400);
                        }
                        return;
                    }

                    // Caso contrário, apenas atualiza o ícone (Página de Explore)
                    this.updateUI(btn, data);
                }
            } catch (error) {
                console.error('Erro ao processar favorito:', error);
            } finally {
                btn.disabled = false;
            }
        },

        updateUI: function(btn, data) {
            const icon = btn.querySelector('.js-favorite-icon');
            const countEl = btn.querySelector('.js-favorite-count');
            
            if (!icon) return;

            if (data.isFavorited) {
                // Estado: Ativo (Vermelho)
                icon.classList.add('fill-current', 'text-red-500');
                icon.classList.remove('text-zinc-300', 'group-hover/fav:text-zinc-400');
                
                if (countEl) {
                    countEl.classList.replace('text-zinc-400', 'text-red-600/80');
                    countEl.textContent = data.totalFavorites;
                }
            } else {
                // Estado: Inativo (Zinc)
                icon.classList.remove('fill-current', 'text-red-500');
                icon.classList.add('text-zinc-300', 'group-hover/fav:text-zinc-400');
                
                if (countEl) {
                    countEl.classList.replace('text-red-600/80', 'text-zinc-400');
                    countEl.textContent = data.totalFavorites;
                }
            }
        },

        checkEmptyState: function() {
            // Se não houver mais itens, recarrega para exibir o Empty State do Twig
            const remainingItems = document.querySelectorAll('[data-favorite-item]');
            if (remainingItems.length === 0) {
                window.location.reload();
            }
        }
    };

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

                // Zinc -> Emerald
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

           // Inicializa botões de favoritos ainda não marcados
            const favoriteButtons = document.querySelectorAll('.js-favorite-btn:not([data-ui-init])');
            
            favoriteButtons.forEach(btn => {
                btn.addEventListener('click', async (e) => {
                    e.preventDefault();
                    e.stopPropagation();
                    await favorites.toggle(btn);
                });
                
                btn.setAttribute('data-ui-init', 'true');
            });
            
            // Inicializa o Stop Propagation (apenas uma vez no document)
            if (!window.ui_stop_prop_init) {
                events.initStopPropagation();
                window.ui_stop_prop_init = true;
            }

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