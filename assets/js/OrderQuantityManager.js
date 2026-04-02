/**
 * Order Quantity Manager
 * Gerencia a alternância entre select fixo e input customizado com validação NumericFormat.
 */
import NumericFormat from './numeric_format.js'
export const OrderQuantityManager = {
    selector: '.js-order-item-quantity-container',

    init() {
        document.querySelectorAll(this.selector).forEach(container => {
            if (container.dataset.uiInit) return;
            this.setupContainer(container);
            container.dataset.uiInit = 'true';
        });
    },

    setupContainer(container) {
        const elements = {
            container: container,
            select: container.querySelector('.js-quantity-select'),
            customWrapper: container.querySelector('.js-custom-quantity-container'),
            input: container.querySelector('.js-custom-quantity-input'),
            feedback: container.querySelector('.js-custom-quantity-feedback'),
            submitBtn: container.closest('form')?.querySelector('button[type="submit"]')
        };

        if (!elements.select || !elements.input) return;

        // Configurações do Produto (Lidas do data-attribute)
        const config = {
            min: parseFloat(elements.input.dataset.min) || 1,
            max: parseFloat(elements.input.dataset.max) || 999,
            isKilogram: elements.input.dataset.unitType === 'kilogram',
            unitLabel: elements.input.dataset.unitType === 'kilogram' ? 'kg' : 'unidades'
        };

        // Inicializa o formatador numérico (Reutilizando sua classe NumericFormat)
        const formatter = this.initFormatter(elements.input, config.isKilogram);

        // Eventos
        elements.select.addEventListener('change', () => {
            // Pequeno delay para garantir que componentes customizados (el-select) atualizem o valor
            setTimeout(() => this.syncVisibility(elements, config, formatter), 50);
        });

        elements.input.addEventListener('input', () => {
            // Revalida o valor ao perder o foco ou ao enviar o formulário
            this.validate(elements, config, formatter);
        });

        elements.input.addEventListener('numberformatchange', () => {
            this.validate(elements, config, formatter);
        });

        // Estado inicial
        this.syncVisibility(elements, config, formatter);
    },

    initFormatter(input, isKilogram) {
        return new NumericFormat(input, isKilogram ? {
            prefix: '',
            suffix: ' kg',
            centsSeparator: ',',
            thousandsSeparator: '.',
            centsLimit: 3
        } : {
            prefix: '',
            suffix: ' un',
            centsSeparator: '',
            thousandsSeparator: '.',
            centsLimit: 0,
            leadingZero: false
        });
    },

    syncVisibility(elements, config, formatter) {
        const isCustom = elements.select.value === 'custom' || elements.select.getAttribute('data-value') === 'custom';
        
        elements.customWrapper.classList.toggle('hidden', !isCustom);

        if (isCustom) {
            elements.input.focus();
            this.validate(elements, config, formatter);
        } else {
            this.toggleError(elements, false);
            if (elements.submitBtn) elements.submitBtn.disabled = false;

            // Formatar o valor para setar em elements.input.value
            const fractionDigits = config.isKilogram ? 3 : 0;
            const formattedMin = config.min.toLocaleString('pt-BR', {
                minimumFractionDigits: fractionDigits,
                maximumFractionDigits: fractionDigits
            });
            elements.input.value = formattedMin;
        }
    },

    parseLocaleFloat(value, locale = 'pt-BR') {
        if (typeof value !== 'string') {
            return NaN;
        }
        
        // Remove todos os separadores de milhares (ponto)
        const sanitizedValue = value.replace(/\./g, '');

        // Substitui a vírgula pelo ponto decimal
        const normalizedValue = sanitizedValue.replace(',', '.');

        return parseFloat(normalizedValue);
    },

    validate(elements, config, formatter) {
        const rawValue = formatter.get();
        const value = this.parseLocaleFloat(rawValue);
        
        let error = '';

        if (isNaN(value) || rawValue === '') {
            error = `Digite um número válido.`;
        } else {
            const roundedValue = config.isKilogram ? parseFloat(value.toFixed(3)) : Math.floor(value);
            if (roundedValue < config.min) {
                const fractionDigits = config.isKilogram ? 3 : 0;
                const formattedMin = config.min.toLocaleString('pt-BR', {
                    minimumFractionDigits: fractionDigits,
                    maximumFractionDigits: fractionDigits
                });
                error = `Mínimo: ${formattedMin} ${config.unitLabel}.`;
            } else if (roundedValue > config.max) {
                const fractionDigits = config.isKilogram ? 3 : 0; 
                
                const formattedMax = config.max.toLocaleString('pt-BR', {
                    minimumFractionDigits: fractionDigits,
                    maximumFractionDigits: fractionDigits
                });
                error = `Máximo: ${formattedMax} ${config.unitLabel}.`;
            }else{
                error = '';
            }
        }

        this.toggleError(elements, error);
    },

    toggleError(elements, message) {
        const hasError = !!message;
        elements.feedback.textContent = message || '';
        
        elements.input.classList.toggle('!border-red-500', hasError);
        elements.input.classList.toggle('!focus:ring-red-500', hasError);

        if (elements.submitBtn) {
            elements.submitBtn.disabled = hasError;
            elements.submitBtn.classList.toggle('opacity-50', hasError);
        }
    },

    reinit() {
        this.init();
    }
};