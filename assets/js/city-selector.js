// assets/js/city-selector.js

export const citySelector = (statesAndCitiesData, stateSelect, citySelect, formId) => {
    
    const allStatesAndCities = statesAndCitiesData;
    
    /**
     * Atualiza o select de cidades com base no estado selecionado.
     */
    const updateCities = (selectedState) => {
        citySelect.innerHTML = '<option value="">Selecione uma cidade</option>';
        citySelect.disabled = true;

        if (!selectedState) {
            return;
        }

        const stateEntry = allStatesAndCities.find(s => 
            s.acronym === selectedState || s.name === selectedState
        );
        
        if (stateEntry) {
            stateEntry.cities.forEach(city => {
                const option = document.createElement('option');
                option.value = city;
                option.textContent = city;
                citySelect.appendChild(option);
            });
            citySelect.disabled = false;
        }
    };

    /**
     * Inicializa a lógica do seletor.
     * @param {string} initialState Valor inicial do estado.
     * @param {string} initialCity Valor inicial da cidade.
     */
    const init = (initialState = '', initialCity = '') => {
            stateSelect.addEventListener('change', (e) => {
                updateCities(e.target.value);
                const event = new CustomEvent('state-changed-' + formId, {
                    detail: { value: e.target.value }
                });
                // Dispara o evento no formulário pai, não no documento.
                stateSelect.closest('form').dispatchEvent(event);
            });

            citySelect.addEventListener('change', (e) => {
                const event = new CustomEvent('city-changed-' + formId, {
                    detail: { value: e.target.value, state: stateSelect.value }
                });
                // Dispara o evento no formulário pai, não no documento.
                citySelect.closest('form').dispatchEvent(event);
            });
            
        if (initialState) {
            stateSelect.value = initialState;
            updateCities(initialState);
            if (initialCity) {
                citySelect.value = initialCity;
            }
        }
    };

    return {
        init,
        updateCities,
    };
};
