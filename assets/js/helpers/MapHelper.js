/**
 * MapHelper - Gerencia Geolocalização e Integração com Mapas
 */
const MapHelper = (function () {
    'use strict';

    const config = {
        selectors: {
            locationTrigger: '[data-get-location]', // Botão que dispara a ação
            latInput: '[data-location-lat]',       // Input (hidden ou não) para lat
            lngInput: '[data-location-lng]',       // Input (hidden ou não) para lng
            loader: '[data-location-loader]',     // Feedback visual de carregamento
            content: '[data-location-content]'     // Conteúdo a ser escondido no loading
        }
    };

    const geo = {
        /**
         * Obtém a posição atual do navegador
         */
        getCurrentPosition() {
            return new Promise((resolve, reject) => {
                if (!navigator.geolocation) {
                    reject(new Error('Browser sem suporte a Geolocation'));
                    return;
                }

                navigator.geolocation.getCurrentPosition(resolve, reject, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            });
        },

        /**
         * Gerencia o clique no botão de localização
         */
        async handleLocationRequest(btn) {
            const container = btn.closest('[data-location-group]') || document;
            const loader = container.querySelector(config.selectors.loader);
            const content = container.querySelector(config.selectors.content);

            try {
                // UI: Loading State
                btn.disabled = true;
                btn.classList.add('opacity-80', 'cursor-wait');
                content?.classList.add('hidden');
                loader?.classList.remove('hidden');

                const position = await this.getCurrentPosition();
                const { latitude, longitude } = position.coords;

                // Se houver inputs de formulário, preenche-os. Caso contrário, redireciona.
                const latInp = container.querySelector(config.selectors.latInput);
                const lngInp = container.querySelector(config.selectors.lngInput);

                if (latInp && lngInp) {
                    latInp.value = latitude;
                    lngInp.value = longitude;
                    // Se o botão for parte de um form, podemos submeter automaticamente
                    btn.closest('form')?.submit();
                } else {
                    const url = new URL(window.location.href);
                    url.searchParams.set('lat', latitude);
                    url.searchParams.set('lng', longitude);
                    window.location.href = url.toString();
                }

            } catch (error) {
                console.error('MapError:', error);
                btn.disabled = false;
                btn.classList.remove('opacity-80', 'cursor-wait');
                content?.classList.remove('hidden');
                loader?.classList.add('hidden');

                const msg = error.code === 1 ? 'Acesso negado à localização.' : 'Erro ao obter localização.';
                alert(msg);
            }
        }
    };

    return {
        init: function () {
            const triggers = document.querySelectorAll(`${config.selectors.locationTrigger}:not([data-map-init])`);

            triggers.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.preventDefault();
                    geo.handleLocationRequest(btn);
                });
                btn.setAttribute('data-map-init', 'true');
            });
        }
    };
})();

export default MapHelper;