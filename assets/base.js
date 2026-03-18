// base.js
import './bootstrap.js';
import './js/jquery/3.1.0/jquery.min.js';
import './js/croppie/croppie.min.js';
import './js/croppie/util/single-crop.min.js'
import 'simplebar';
import '@tailwindplus/elements';
import { initializeGoogleMaps } from './js/map-loader.min.js';
import { citySelector } from './js/city-selector.min.js';
import Cleave from 'cleave.js';
import PushManager from './js/push_manager.min.js';
import { initializeChatSafely } from './js/chat-loader.min.js';
import NumericFormat from './js/numeric_format.js'

const Urbyn = {
    // Armazenamos o momento exato em que o script carregou
    pageLoadTimestamp: Date.now(),

    // Inicializa os disparadores de alertas
    initAlerts: function() {
        document.addEventListener('click', function(event) {
            // Verifica se o clique foi no botão de fechar ou em um elemento dentro dele (ícone)
            const dismissButton = event.target.closest('[data-dismiss="alert"]');
            
            if (dismissButton) {
                // Encontra o alerta pai (a div com role="alert")
                const alert = dismissButton.closest('[role="alert"]');
                
                if (alert) {
                    // Adicionamos um efeito de saída suave antes de remover do DOM
                    alert.style.transition = 'opacity 0.3s ease, transform 0.3s ease';
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateX(10px)'; // Efeito de "slide" para fora

                    // Remove do DOM após a animação
                    setTimeout(() => {
                        alert.remove();
                    }, 300);
                }
            }
        });
    },

    categorySelect: function() {
        
        const categorySelect = document.querySelector('.form_category');
        const subcategorySelect = document.querySelector('.form_subcategory');
        
        // Variável para controlar a requisição ativa
        let abortController = null;

        if (!categorySelect || !subcategorySelect) return;

        const apiEndpoint = categorySelect.dataset.subcategoriesUrl;
        if (!apiEndpoint) return;

        async function loadSubcategories(selectedCategory, initialSubcategoryValue = null) {
            // Cancela a requisição anterior se existir
            if (abortController) {
                abortController.abort();
            }
            abortController = new AbortController();

            subcategorySelect.innerHTML = '<option value="">Carregando...</option>';
            subcategorySelect.disabled = true;

            if (!selectedCategory) {
                subcategorySelect.innerHTML = '<option value="">Selecione uma categoria primeiro</option>';
                return;
            }

            try {
                const response = await fetch(`${apiEndpoint}/${selectedCategory}`, {
                    signal: abortController.signal
                });
                
                if (!response.ok) throw new Error('Erro na rede');
                
                const subcategories = await response.json();

                subcategorySelect.innerHTML = '<option value="">Selecione uma subcategoria...</option>';
                subcategories.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.label;
                    if (initialSubcategoryValue && item.value === initialSubcategoryValue) {
                        option.selected = true;
                    }
                    subcategorySelect.appendChild(option);
                });

                subcategorySelect.disabled = false;
            } catch (error) {
                if (error.name === 'AbortError') return; // Ignora erros de cancelamento proposital
                subcategorySelect.innerHTML = '<option value="">Erro ao carregar</option>';
                console.error('Erro:', error);
            }
        }

        // Verifica se o atributo 'data-auto-load' existe e é 'true'
        const shouldAutoLoad = categorySelect.getAttribute('data-auto-load') === 'true';

        if (shouldAutoLoad) {
            const initialCategoryValue = categorySelect.value;
            if (initialCategoryValue) {
                loadSubcategories(initialCategoryValue, subcategorySelect.value);
            }
        }

        categorySelect.addEventListener('change', function () {
            loadSubcategories(this.value);
        });

    },

    phoneMask: function() {
        // Função de formatação 
        const applyMask = (value) => {
            let cleanValue = value.replace(/\D/g, '');
            if (cleanValue.length > 11) cleanValue = cleanValue.slice(0, 11);

            let formatted = '';
            if (cleanValue.length > 0) {
                formatted = '(' + cleanValue.slice(0, 2);
                if (cleanValue.length > 2) {
                    formatted += ') ' + cleanValue.slice(2, 7);
                }
                if (cleanValue.length > 7) {
                    formatted += '-' + cleanValue.slice(7, 11);
                }
            }
            return formatted;
        };

        // Lida com Inputs (Interativo) 
        const inputs = document.querySelectorAll('[data-phone-mask]');
        inputs.forEach(input => {
            input.addEventListener('input', (e) => {
                e.target.value = applyMask(e.target.value);
            });
            // Formata o valor inicial caso já exista (ex: edição) 
            if (input.value) input.value = applyMask(input.value);
        });

        // Lida com Elementos de Texto (Estático como <dd>, <span>, etc) 
        const elements = document.querySelectorAll('[data-phone-format]');
        elements.forEach(el => {
            el.textContent = applyMask(el.textContent);
        });
    },
    /**
     * Inicializa o gerenciamento de upload de imagens (Capa/Logo e etc)
     * Melhora: Só desabilita o submit se o campo for obrigatório
     */
    initImageUploads: function() {
        const forms = document.querySelectorAll('.js-form-image');
        
        forms.forEach(form => {
            const fileInput = form.querySelector('.js-file-upload');
            const submitBtn = form.querySelector('.js-submit-btn');
            const deleteButton = form.querySelector('.js-delete-btn');
            const deleteCheckbox = form.querySelector('.js-delete-checkbox');

            if (!fileInput || !submitBtn) return;

            const isRequired = fileInput.hasAttribute('required');

            const updateSubmitState = () => {
                // Se NÃO for obrigatório, o botão fica sempre ativo.
                // Se FOR obrigatório, só ativa se houver arquivo.
                if (isRequired) {
                    submitBtn.disabled = (fileInput.files.length === 0);
                } else {
                    submitBtn.disabled = false;
                }
            };

            // Listener de mudança de arquivo
            fileInput.addEventListener('change', updateSubmitState);

            // Listener de Deleção
            if (deleteButton && deleteCheckbox) {
                deleteButton.addEventListener('click', (e) => {
                    e.preventDefault();
                    deleteCheckbox.checked = true;
                    form.submit();
                });
            }

            // Estado inicial
            updateSubmitState();
        });
    },
    /**
     * Live Time Update
     */
    updateLivePrevision: function() {
        const hourElements = document.querySelectorAll('.js-hour-up');
        if (hourElements.length === 0) return;

        // Calculamos quantos minutos se passaram desde Date.now() inicial
        const now = Date.now();
        const minutesElapsed = Math.floor((now - this.pageLoadTimestamp) / 60000);

        hourElements.forEach(el => {
            const baseTime = el.dataset.time; // Ex: "14:00"
            if (!baseTime) return;

            const [hours, minutes] = baseTime.split(':').map(Number);
            
            // Criamos a nova previsão somando os minutos decorridos
            const previsionDate = new Date();
            previsionDate.setHours(hours, minutes + minutesElapsed, 0);

            const formattedTime = previsionDate.toLocaleTimeString('pt-BR', {
                hour: '2-digit',
                minute: '2-digit',
                hour12: false
            });

            // Só atualiza o DOM se a hora realmente mudou
            if (el.textContent !== formattedTime) {
                el.textContent = formattedTime;
            }
        });
    },

    /**
     * Inicializador dos timers do projeto
     */
    initTimers: function() {
        this.updateLivePrevision();
        // Roda a cada 30 segundos para precisão na virada do minuto
        setInterval(() => this.updateLivePrevision(), 30000);
    },

    /**
     * Insere uma mensagem de erro DENTRO de um container específico
     */
    showInternalMessage: function(container, message, type = 'error') {
        // 1. Remove mensagens anteriores dentro deste container para não duplicar
        const existingMsg = container.querySelector('.js-field-error');
        if (existingMsg) existingMsg.remove();

        // 2. Cria o elemento da mensagem
        const msg = document.createElement('div');
        msg.className = `js-field-error w-full text-[10px] font-bold py-2 px-3 rounded-lg animate-in fade-in slide-in-from-top-1 ${
            type === 'error' 
                ? 'bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400' 
                : 'bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 dark:text-indigo-400'
        }`;
        
        // Adicionei um ícone pequeno para combinar com o estilo do Urbyn
        msg.innerHTML = `
            <div class="flex items-center gap-2">
                <span class="flex-shrink-0 w-1 h-1 rounded-full bg-current"></span>
                ${message}
            </div>
        `;

        // 3. Insere como ÚLTIMO filho do container
        container.appendChild(msg);

        // 4. Auto-destruição
        setTimeout(() => {
            msg.classList.add('opacity-0', 'scale-95');
            setTimeout(() => msg.remove(), 300);
        }, 5000);
    },
    /**
     * Exibe uma notificação temporária
     */
    showToast: function(message, type = 'info') {
        const toast = document.createElement('div');
        toast.className = `fixed bottom-5 right-5 z-50 animate-in fade-in slide-in-from-right-5 p-4 rounded-2xl shadow-2xl text-white font-bold text-sm transition-all duration-300 ${
            type === 'error' ? 'bg-red-500' : 'bg-indigo-600'
        }`;
        toast.innerHTML = message;
        
        document.body.appendChild(toast);
        
        setTimeout(() => {
            toast.classList.add('opacity-0', 'translate-x-full');
            setTimeout(() => toast.remove(), 300);
        }, 4000);
    },
    /**
     * Formatar valores em centavos para o formato de moeda BRL (R$).
     */
    formatCurrency: function(cents) {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(cents / 100);
    },

    showSmooth: function(el) {
        if (!el) return;
        el.classList.remove('hidden');
        // Força um reflow para o browser notar que o hidden saiu
        void el.offsetWidth; 
        el.classList.add('opacity-100', 'translate-y-0');
        el.classList.remove('opacity-0', 'translate-y-2');
    },

    hideSmooth: function(el) {
        if (!el || el.classList.contains('hidden')) return;
        el.classList.add('opacity-0', 'translate-y-2');
        el.classList.remove('opacity-100', 'translate-y-0');
        
        // Aguarda a transição do CSS (300ms conforme seu Twig) antes de dar hidden
        setTimeout(() => {
            if (el.classList.contains('opacity-0')) {
                el.classList.add('hidden');
            }
        }, 500);
    },

    /**
     * Função Auxiliar para limpar inputs escondidos
     */
    clearInputsRadios: function(container) {
        if (!container) return;
        container.querySelectorAll('input[type="radio"]').forEach(input => {
            input.checked = false;
        });
    },

    /**
     * Lógica de Edição de Agendamento (Admin/Order Details)
     */
    editSchedule: function() {
        const editForm = document.querySelector('.js-edit-schedule-form');
        if (!editForm) return;

        const elScheduleContainer = document.getElementById('js-schedule-container');
        const scheduleTypeOptions = editForm.querySelectorAll('.js-schedule-type-option');
        const scheduleOptionsContainer = document.getElementById('js-schedule-options-container');
        const dayInputs = editForm.querySelectorAll('.js-schedule-day');
        const hourContainer = document.getElementById('js-hour-container');
        const template = editForm.querySelector('#js-hour-item-template');

        /**
         * Renderiza o Grid de Horas baseado no dia selecionado
         */
        const renderHours = () => {
            if (!hourContainer || !template) return;

            const datasetKey = elScheduleContainer.dataset.defaultType === 'delivery' ? 'deliveryHours' : 'pickupHours';

            var selectedDay = editForm.querySelector('.js-schedule-day:checked');
            if (!selectedDay) {
                if (dayInputs[0]) {
                    dayInputs[0].checked = true;
                    selectedDay = dayInputs[0];
                }else{
                    hourContainer.innerHTML = '<p class="col-span-full text-[10px] text-gray-400 text-center py-4 italic uppercase font-black">Selecione um dia para ver horários</p>';
                    return;
                }
            }

            const hoursData = selectedDay.dataset[datasetKey] || '[]';
            let hours = [];
            try {
                hours = JSON.parse(hoursData);
            } catch (e) { console.error("Erro slots:", e); }

            hourContainer.style.opacity = '0';

            setTimeout(() => {
                hourContainer.innerHTML = '';
                if (hours.length === 0) {
                    hourContainer.innerHTML = '<p class="col-span-full text-[10px] text-amber-500 text-center py-4 font-black uppercase">Nenhum horário disponível para este dia.</p>';
                } else {
                    const fragment = document.createDocumentFragment();
                    
                    hours.forEach(hour => {
                        const clone = template.content.cloneNode(true);
                        const input = clone.querySelector('.js-scheduled-hour');
                        if (
                            hourContainer.dataset.currentHour &&
                            hour === hourContainer.dataset.currentHour
                        ) {
                            input.setAttribute('checked', '');
                            input.setAttribute('aria-checked', 'true');
                        }
                        // Faz as substituições
                        const html = clone.firstElementChild.outerHTML
                            .replace(/__HOUR__/g, hour);

                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = html;
                        
                        fragment.appendChild(tempDiv.firstElementChild);
                    });
                    
                    hourContainer.appendChild(fragment);
                }
                hourContainer.style.opacity = '1';
            }, 150);
        };

        // --- Listeners de Tipo (Imediato vs Agendado) ---
        scheduleTypeOptions.forEach(opt => {
            opt.addEventListener('change', (e) => {
                if (e.target.value === 'immediate') {
                    this.hideSmooth(scheduleOptionsContainer);
                    this.clearInputsRadios(scheduleOptionsContainer);
                } else {
                    this.showSmooth(scheduleOptionsContainer);
                    renderHours(); // Garante que renderize ao mostrar
                }
            });
        });

        // --- Listeners de Dia ---
        dayInputs.forEach(input => {
            if (input === dayInputs[0] && !editForm.querySelector('.js-schedule-day:checked')) {
                input.checked = true;
            }
            input.addEventListener('change', renderHours);
        });

        // --- Validação antes do Submit ---
        editForm.addEventListener('submit', (e) => {
            let errors = [];
            const scheduleType = editForm.querySelector('.js-schedule-type-option:checked');
            
            if (!scheduleType) {
                errors.push("Selecione o tipo de agendamento.");
            } else if (scheduleType.value === 'scheduled') {
                const selectedDay = editForm.querySelector('.js-schedule-day:checked');
                const selectedHour = editForm.querySelector('.js-scheduled-hour:checked');

                if (!selectedDay) errors.push("Selecione o dia desejado.");
                else if (!selectedHour) errors.push("Selecione um horário disponível.");
            }

            const submitBtn = editForm.querySelector('button[type="submit"]');

            if (errors.length > 0) {
                e.preventDefault();
                this.showInternalMessage(editForm, errors[0], 'error');
                
                if (submitBtn && submitBtn.dataset.originalText) {
                    submitBtn.innerHTML = submitBtn.dataset.originalText;
                    submitBtn.classList.remove("pointer-events-none", "opacity-70");
                }
            } else {
                if (submitBtn) submitBtn.disabled = true;
            }
        });

        // --- Estado Inicial ---
        const activeType = editForm.querySelector('.js-schedule-type-option:checked');
        if (activeType) {
            // Pequeno delay para a animação smooth funcionar na abertura do modal
            setTimeout(() => {
                if (activeType.value === 'scheduled') {
                    this.showSmooth(scheduleOptionsContainer);
                    renderHours();
                }
            }, 100);
        }
    },

/**
 * Gerencia a troca de logística
 */
editLogistics: function() {
    const editForm = document.querySelector('.js-edit-logistics-form');
    if (!editForm) return;

    const deliveryTypeInputs = editForm.querySelectorAll('.js-delivery-type-option');
    const pickupContainer = editForm.querySelector('#js-pickup-selection-container');
    const deliveryContainer = editForm.querySelector('#js-delivery-selection-container');

    const toggleLogistics = (input) => {
        const type = input.value; // 'delivery' ou 'pickup' (baseado no Enum value)

        if (type === 'delivery') {
            this.showSmooth(deliveryContainer);
            this.hideSmooth(pickupContainer);
        } else if (type === 'pickup') {
            this.showSmooth(pickupContainer);
            this.hideSmooth(deliveryContainer);
        }
    };

    deliveryTypeInputs.forEach(input => {
        input.addEventListener('change', () => toggleLogistics(input));
    });

    // Validação no Submit do Modal
    editForm.addEventListener('submit', (e) => {
        let errors = [];
        const selectedType = editForm.querySelector('.js-delivery-type-option:checked');

        if (!selectedType) {
            errors.push("Selecione o tipo de logística.");
        } else {
            const typeValue = selectedType.value;
            if (typeValue === 'delivery') {
                const addressSelect = editForm.querySelector('.js-delivery-address-radio');
                if (!addressSelect.value) errors.push("Selecione o endereço de entrega.");
            } else if (typeValue === 'pickup') {
                const pickupSelect = editForm.querySelector('.js-pickup-location-radio');
                if (!pickupSelect.value) errors.push("Selecione o local de retirada.");
            }
        }

        if (errors.length > 0) {
            e.preventDefault();
            this.showInternalMessage(editForm, errors[0], 'error');
            
            // Reabilita o botão caso o seu componente de dialog o bloqueie no click
            const submitBtn = editForm.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.classList.remove("pointer-events-none", "opacity-70");
            }
        }
    });

    // Estado inicial
    const currentType = editForm.querySelector('.js-delivery-type-option:checked');
    if (currentType) {
        setTimeout(() => toggleLogistics(currentType), 150);
    }
},

    editPayment: function() {
        const editForm = document.querySelector('.js-edit-payment-form');
        if (!editForm) return;

        const paymentFlowInputs = editForm.querySelectorAll('.js-payment-flow-option');
        const methodsOnline = editForm.querySelector('#js-methods-online');
        const methodsLocal = editForm.querySelector('#js-methods-local');

        const togglePaymentFlow = (input) => {
            const flow = input.dataset.flow; // 'online' ou 'on_delivery'

            if (flow === 'online') {
                this.showSmooth(methodsOnline);
                this.hideSmooth(methodsLocal);
                this.clearInputsRadios(methodsLocal);
            } else if (flow === 'on_delivery') {
                this.showSmooth(methodsLocal);
                this.hideSmooth(methodsOnline);
                this.clearInputsRadios(methodsOnline);
            }
        };

        paymentFlowInputs.forEach(input => {
            input.addEventListener('change', () => togglePaymentFlow(input));
        });
    
        // --- Validação de Contexto antes do Submit ---
        editForm.addEventListener('submit', (e) => {
            let errors = [];

            // Validar Fluxo Principal
            const selectedFlow = editForm.querySelector('.js-payment-flow-option:checked');
            
            if (!selectedFlow) {
                errors.push("Selecione como o pagamento será processado (Online ou no Local).");
            } else {
                const flowValue = selectedFlow.dataset.flow; // online ou on_delivery
                
                // Validar Sub-métodos baseados no fluxo
                const subMethodOnline = editForm.querySelector('.js-online-method-option:checked');
                const subMethodLocal = editForm.querySelector('.js-local-method-option:checked');

                if (flowValue === 'online' && !subMethodOnline) {
                    errors.push("Selecione o método de pagamento online (Pix, Cartão...).");
                }
                
                if (flowValue === 'on_delivery' && !subMethodLocal) {
                    errors.push("Selecione como será o pagamento no local (Dinheiro, Cartão...).");
                }
            }

            // --- Execução do Bloqueio ---
            const submitBtn = editForm.querySelector('button[type="submit"]');
            if (errors.length > 0) {
                e.preventDefault();
                this.showInternalMessage(editForm, errors[0], 'error');
                if (submitBtn && submitBtn.dataset.originalText) {
                    submitBtn.innerHTML = submitBtn.dataset.originalText;
                    submitBtn.classList.remove("pointer-events-none", "opacity-70");
                }
            } else {
                // Feedback visual de carregamento no botão
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            }
        });

        // Estado Inicial ao abrir o modal
        const currentFlow = editForm.querySelector('.js-payment-flow-option:checked');
        if (currentFlow) {
            setTimeout(() => togglePaymentFlow(currentFlow), 100);
        }
    },
    
    /**
     * Lógica de checkout
     */
    checkout: function() {
        const checkoutForm = document.querySelector('.js-checkout-form');
        if (!checkoutForm) return;

        const deliveryOptions = checkoutForm.querySelectorAll('.js-delivery-type-option');
        const paymentFlowInputs = checkoutForm.querySelectorAll('.js-payment-flow-option');
        const pickupContainer = document.getElementById('js-pickup-selection-container');
        const deliveryContainer = document.getElementById('js-delivery-selection-container');
        const methodsOnline = document.getElementById('js-methods-online');
        const methodsLocal = document.getElementById('js-methods-local');
        // Summary
        const elShippingFee = checkoutForm.querySelector('.js-shipping-fee');
        const elShippingName = checkoutForm.querySelector('.js-shipping-fee-name');
        const elDiscount = checkoutForm.querySelector('.js-discount');
        const elSubtotal = checkoutForm.querySelector('.js-subtotal');
        const elTotal = checkoutForm.querySelector('.js-total');

        // Dados opcionas no checkout
        const elScheduleContainer = document.getElementById('js-schedule-container');
        const hasSchedule = elScheduleContainer !== null;
        const echeduleSessionTitle = document.querySelector('.js-schedule-session-title');
        const echeduleDeliveryDesc = document.querySelector('.js-schedule-delivery-desc');
        const echedulePickupDesc = document.querySelector('.js-schedule-pickup-desc');
        const scheduleTypeOptions = document.querySelectorAll('.js-schedule-type-option');
        const scheduleOptionsContainer = document.getElementById('js-schedule-options-container');
        const dayInputs = document.querySelectorAll('.js-schedule-day');
        const hourContainer = document.getElementById('js-hour-container');

        const renderHours = () => {
            const activeDelivery = checkoutForm.querySelector('.js-delivery-type-option:checked');
            const type = activeDelivery ? activeDelivery.value : 'delivery';
            const datasetKey = type === 'delivery' ? 'deliveryHours' : 'pickupHours';
            const template = document.getElementById('js-hour-item-template');

            // FILTRAR VISIBILIDADE DOS DIAS
            let firstAvailableDay = null;
            
            dayInputs.forEach(input => {
                const hoursForThisDay = JSON.parse(input.dataset[datasetKey] || '[]');
                const dayCard = input.closest('.card-selector'); // Seleciona o label pai

                if (hoursForThisDay.length === 0) {
                    dayCard.classList.add('hidden');
                    if (input.checked) input.checked = false;
                } else {
                    dayCard.classList.remove('hidden');
                    if (!firstAvailableDay) firstAvailableDay = input;
                }
            });

            // AUTO-SELEÇÃO
            let selectedDay = checkoutForm.querySelector('.js-schedule-day:checked');
            if (!selectedDay && firstAvailableDay) {
                firstAvailableDay.checked = true;
                selectedDay = firstAvailableDay;
            }

            // RENDERIZAÇÃO DO GRID DE HORAS
            if (!selectedDay || !hourContainer || !template) {
                hourContainer.innerHTML = '<p class="col-span-full text-xs text-gray-500 text-center py-4 italic">Nenhum horário disponível para esta modalidade.</p>';
                return;
            }

            const hoursData = selectedDay.dataset[datasetKey];
            let hours = [];
            try {
                hours = JSON.parse(hoursData || '[]');
            } catch (e) { console.error("Erro slots:", e); }

            hourContainer.style.opacity = '0';

            setTimeout(() => {
                hourContainer.innerHTML = '';

                if (hours.length === 0) {
                    hourContainer.innerHTML = '<p class="col-span-full text-xs text-gray-500 text-center py-4">Nenhum horário disponível.</p>';
                } else {
                    const fragment = document.createDocumentFragment();
                    hours.forEach(hour => {
                        const clone = template.content.cloneNode(true);
                        // Substitui o placeholder no template pelo valor real da hora
                        const html = clone.firstElementChild.outerHTML.replace(/__HOUR__/g, hour);
                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = html;
                        fragment.appendChild(tempDiv.firstElementChild);
                    });
                    hourContainer.appendChild(fragment);
                }
                hourContainer.style.opacity = '1';
            }, 150);
        };

        if (hasSchedule) {

            scheduleTypeOptions.forEach(opt => {
                // Marcar o primeiro como checado
                if (opt === scheduleTypeOptions[0]) {
                    opt.checked = true;
                }

                opt.addEventListener('change', (e) => {
                    const radio = e.target;
                    const type = radio.value; // 'immediate' ou 'scheduled'
                    if (type === 'immediate') {
                        this.hideSmooth(scheduleOptionsContainer);
                        // Limpar seleçoes
                        this.clearInputsRadios(scheduleOptionsContainer);
                    } else if (type === 'scheduled') {
                        this.showSmooth(scheduleOptionsContainer);
                    }
                });
                
            });

            dayInputs.forEach(input => {
                if (input === dayInputs[0]) input.checked = true;
                input.addEventListener('change', renderHours);
            });
            
            // Executa a primeira vez para carregar o grid inicial
            renderHours();
        }

        /**
         * Listener para Opções de Logística
         */
        deliveryOptions.forEach(opt => {
            // Marcar o primeiro como checado
            if (opt === deliveryOptions[0]) {
                opt.checked = true;
            }
            
            opt.addEventListener('change', (e) => {
                const radio = e.target;
                // Pegamos o valor puro do 'data-cost' que injetamos no Form Symfony
                const feeCents = parseInt(radio.dataset.cost || 0);
                const type = radio.value; // 'delivery' ou 'pickup'

                if (elShippingFee) {
                    // Atualizamos o atributo para o cálculo do total
                    elShippingFee.dataset.value = feeCents;
                    // Atualizamos o visual para o usuário
                    elShippingFee.textContent = this.formatCurrency(feeCents);
                }

                if (elShippingName) {
                    elShippingName.textContent = type === 'pickup' ? 'Taxa de Retirada' : 'Taxa de Entrega';
                    if (hasSchedule){
                        echeduleSessionTitle.textContent = type === 'pickup' ? 'Quando deseja retirar?' : 'Quando deseja receber?';
                        if (type === 'pickup') {
                            this.showSmooth(echedulePickupDesc);
                            this.hideSmooth(echeduleDeliveryDesc);
                        } else if (type === 'delivery') {
                            this.showSmooth(echeduleDeliveryDesc);
                            this.hideSmooth(echedulePickupDesc);
                        }
                    }
                }
                
                // Quando mudar de Entrega para Retirada, precisamos atualizar o grid de horas
                if (hasSchedule) {
                    renderHours();
                }

                updateTotal();

                if (type === 'pickup') {
                    this.showSmooth(pickupContainer);
                    this.hideSmooth(deliveryContainer);
                } else if (type === 'delivery') {
                    this.showSmooth(deliveryContainer);
                    this.hideSmooth(pickupContainer);
                }
            });
        });

        /**
         * Função de Soma (Calcula com base nos data-attributes atuais)
         */
        const updateTotal = () => {
            const subtotal = parseInt(elSubtotal?.dataset.value || 0);
            const shipping = parseInt(elShippingFee?.dataset.value || 0);
            const discount = parseInt(elDiscount?.dataset.value || 0);

            const totalCents = (subtotal + shipping) - discount;
            if (elTotal) {
                elTotal.dataset.value = totalCents;
                elTotal.textContent = this.formatCurrency(totalCents);
            }
        };

        /**
         * Gerenciamento de Fluxo de Pagamento (Online vs Local)
         */
        paymentFlowInputs.forEach(input => {
            // Marcar o primeiro como checado
            if (input === paymentFlowInputs[0]) {
                input.checked = true;
            }

            input.addEventListener('change', (e) => {
                const flow = e.target.dataset.flow; // 'online' ou 'on_delivery'

                if (flow === 'online') {
                    this.showSmooth(methodsOnline);
                    this.hideSmooth(methodsLocal);
                    // Resetamos a seleção do grupo que ficou escondido para evitar conflitos no POST
                    this.clearInputsRadios(methodsLocal);
                } else if (flow === 'on_delivery') {
                    this.showSmooth(methodsLocal);
                    this.hideSmooth(methodsOnline);
                    this.clearInputsRadios(methodsOnline);
                }
            });
        });

        const currentDelivery = checkoutForm.querySelector('.js-delivery-type-option:checked');
        if (currentDelivery) {
            currentDelivery.dispatchEvent(new Event('change'));
        }

        const currentFlow = checkoutForm.querySelector('.js-payment-flow-option:checked');
        if (currentFlow) {
            currentFlow.dispatchEvent(new Event('change'));
        }

        if (hasSchedule) {
            const currentType = document.querySelector('.js-schedule-type-option:checked');
            if (currentType) {
                currentType.dispatchEvent(new Event('change'));
            }
        }

        /**
         * Validação de Contexto antes do Submit
         */
        checkoutForm.addEventListener('submit', (e) => {
            let errors = [];

            // --- Validação de Logística ---
            const deliveryType = checkoutForm.querySelector('.js-delivery-type-option:checked');
            if (!deliveryType) {
                errors.push("Selecione uma opção de logística (Entrega ou Retirada).");
            } else {
                if (deliveryType.value === 'delivery') {
                    const address = checkoutForm.querySelector('.js-delivery-address-select');
                    if (!address || !address.value) errors.push("Por favor, selecione um endereço de entrega.");
                } else {
                    const pickup = checkoutForm.querySelector('.js-pickup-location-select');
                    if (!pickup || !pickup.value) errors.push("Por favor, selecione o local de retirada.");
                }
            }

            // --- Validação de Agendamento ---
            if (hasSchedule) {
                const scheduleType = checkoutForm.querySelector('.js-schedule-type-option:checked');
                if (scheduleType && scheduleType.value === 'scheduled') {
                    const selectedDay = checkoutForm.querySelector('.js-schedule-day:checked');
                    const selectedHour = checkoutForm.querySelector('.js-scheduled-hour:checked');

                    if (!selectedDay) {
                        errors.push("Por favor, selecione um dia para o agendamento.");
                    } else if (!selectedHour) {
                        errors.push("Por favor, selecione um horário para o agendamento.");
                    }
                }
            }

            // --- Validação de Pagamento ---
            const paymentFlow = checkoutForm.querySelector('.js-payment-flow-option:checked');
            if (!paymentFlow) {
                errors.push("Selecione como deseja pagar (Online ou no Local).");
            } else {
                const flowValue = paymentFlow.dataset.flow; // online ou on_delivery
                const subMethodOnline = checkoutForm.querySelector('.js-online-method-option:checked');
                const subMethodLocal = checkoutForm.querySelector('.js-local-method-option:checked');

                if (flowValue === 'online' && !subMethodOnline) {
                    errors.push("Selecione o método de pagamento online (Pix, Cartão...).");
                }
                if (flowValue === 'on_delivery' && !subMethodLocal) {
                    errors.push("Selecione como pagará no local (Dinheiro, Cartão...).");
                }
            }

            // --- Execução do Bloqueio ---
            const submitBtn = checkoutForm.querySelector('button[type="submit"]');

            if (errors.length > 0) {
                e.preventDefault();
                this.showToast(errors[0], 'error'); // Usando um toast para não quebrar o layout
                
                const firstErrorEl = document.querySelector('.card-selector');
                firstErrorEl?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                if (submitBtn && submitBtn.dataset.originalText) {
                    submitBtn.innerHTML = submitBtn.dataset.originalText;
                    submitBtn.classList.remove("pointer-events-none", "opacity-70");
                }
            } else {
                // Feedback visual de carregamento no botão
                if (submitBtn) {
                    submitBtn.disabled = true;
                }
            }
        });
    },

    initSlugChecker: function() {
        const form = document.querySelector('.js-slug-checker-form');
        if (!form) return;

        const input = form.querySelector('.js-slug-checker-input');
        const feedback = document.querySelector('.js-slug-checker-help-text');
        let timeout = null;

        input.addEventListener('input', () => {
            clearTimeout(timeout);
            const value = input.value.trim();
            const url = input.dataset.checkSlugUrl;

            // Reset UI
            feedback.textContent = 'Verificando disponibilidade...';
            feedback.className = 'mt-2 text-xs font-medium text-gray-400 js-slug-checker-help-text';

            if (value.length < 3) {
                feedback.textContent = 'Mínimo de 3 caracteres.';
                feedback.classList.replace('text-gray-400', 'text-orange-500');
                return;
            }

            timeout = setTimeout(() => {
                fetch(`${url}?slug=${encodeURIComponent(value)}`)
                    .then(res => res.json())
                    .then(data => {
                        feedback.textContent = data.message;
                        feedback.className = 'mt-2 text-xs font-medium js-slug-checker-help-text ' + 
                            (data.available ? 'text-green-500' : 'text-red-500');
                    })
                    .catch(() => {
                        feedback.textContent = 'Erro ao conectar com o servidor.';
                        feedback.className = 'mt-2 text-xs font-medium text-gray-500 js-slug-checker-help-text';
                    });
            }, 400);
        });
    },

    /**
     * Gerencia globalmente os estados de carregamento dos botões de submit.
     */
    initSubmitHandlers: function() {
        const submitButtons = document.querySelectorAll("form button[type=submit]");
        
        submitButtons.forEach(button => {
            button.addEventListener("click", (e) => {
                // Se explicitamente definido como falso, ignoramos a lógica de loading
                if (button.dataset.loading === "false") return;

                const form = button.closest("form");
                if (!form) return;

                // Se o formulário for inválido, o navegador já mostra os erros nativos
                if (!form.checkValidity()) return;

                // Lógica de arquivos: detecta se o upload será "pesado"
                let fileCount = 0;
                form.querySelectorAll("input[type=file]").forEach(input => {
                    fileCount += input.files.length;
                });

                // Se houver muitos arquivos (ex: mais de 3), avisamos o usuário via Toast
                if (fileCount > 3) {
                    this.showToast("Enviando vários arquivos... Isso pode levar um momento.", "info");
                }

                // Preserva o label original para o botão
                if (!button.dataset.originalText) {
                    button.dataset.originalText = button.innerHTML;
                }

                // Estilo Urbyn: Spinner + Texto de Aguarde
                button.innerHTML = `
                    <svg class="animate-spin h-4 w-4 text-current inline-block mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Aguarde...
                `;
                
                button.classList.add("pointer-events-none", "opacity-70");
            });
        });
    },

    // auto-executar
    init: function() {
        this.initSlugChecker();
        this.checkout();
        this.initSubmitHandlers();
        this.editPayment();
        this.editLogistics();
        this.editSchedule();
        this.initTimers();
        this.initImageUploads();
        this.phoneMask();
        this.categorySelect();
        this.initAlerts();
    }
};


// Chama a função no carregamento inicial da página.
//document.addEventListener('DOMContentLoaded', theme);
// Isso garante que o listener seja reanexado ao novo DOM.
document.addEventListener('turbo:load', theme);

function theme() {

    Urbyn.init();

    /** Serviço de Notificação Push **/
    const vapidPublicKey = document.body.dataset.vapidPublicKey;
    if (vapidPublicKey) {
        new PushManager(vapidPublicKey);
    }

    // Função global para inicializar máscaras em um elemento ou container
    window.initNumericMasks = function(container = document) {
        container.querySelectorAll('[data-price], [data-amount], [data-currency]').forEach(el => {
            // Evita inicializar duas vezes se o campo já tiver a máscara
            if (!el.dataset.maskInitialized) {
                new NumericFormat(el, { prefix: '' });
                el.dataset.maskInitialized = "true";
            }
        });
        
        container.querySelectorAll('[data-kilogram]').forEach(el => {
            if (!el.dataset.maskInitialized) {
                new NumericFormat(el, {
                    prefix: '',
                    suffix: ' kg',
                    centsSeparator: ',',
                    thousandsSeparator: '.',
                    centsLimit: 3
                });
                el.dataset.maskInitialized = "true";
            }
        });

        container.querySelectorAll('[data-unit]').forEach(el => {
            if (!el.dataset.maskInitialized) {
                new NumericFormat(el, {
                    prefix: '',
                    suffix: ' un',
                    centsSeparator: '',
                    thousandsSeparator: '.',
                    centsLimit: 0,
                    leadingZero: false
                });
                el.dataset.maskInitialized = "true";
            }
        });
    };
    window.initNumericMasks();
    /**
     * Validação de Inputs (Pattern-based)
     */
    window.initPatternValidations = function (container = document) {
        const inputs = container.querySelectorAll('[data-pattern]');

        inputs.forEach(input => {
            // Evita duplicar listeners se a função for chamada no container pai
            if (input.dataset.patternInitialized) return;

            const patternData = JSON.parse(input.getAttribute('data-pattern'));
            const pattern = new RegExp(patternData.pattern);
            const message = patternData.message;
            const feedbackId = patternData['feedback-id'];
            const feedback = feedbackId ? document.getElementById(feedbackId) : null;
            const debounceDelay = 1000;
            let typingTimer = null;

            const showMessage = (text) => {
                if (feedback) {
                    feedback.innerText = text;
                    feedback.classList.remove('hidden');
                }
            };

            const hideMessage = () => {
                if (feedback) {
                    feedback.innerText = '';
                    feedback.classList.add('hidden');
                }
            };

            const applyValidStyles = (input) => {
                input.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-500', 'dark:border-red-500');
                input.classList.add('border-slate-200', 'dark:border-slate-700', 'focus:border-indigo-500');
            };

            const applyInvalidStyles = (input) => {
                input.classList.remove('border-slate-200', 'dark:border-slate-700', 'focus:border-indigo-500');
                input.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-500', 'dark:border-red-500');
            };

            const validate = () => {
                const value = input.value.trim();

                if (value === '') {
                    input.setCustomValidity('');
                    hideMessage();
                    applyValidStyles(input);
                    return;
                }

                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    const isValid = pattern.test(value);
                    if (isValid) {
                        input.setCustomValidity('');
                        hideMessage();
                        applyValidStyles(input);
                    } else {
                        input.setCustomValidity(message);
                        showMessage(message);
                        applyInvalidStyles(input);
                    }
                }, debounceDelay);
            };

            input.addEventListener('input', validate);
            input.addEventListener('change', validate);
            input.addEventListener('focus', hideMessage);
            
            // Marca como inicializado
            input.dataset.patternInitialized = "true";
        });
    };
    window.initPatternValidations();

    /**
     * Tenta inicializar o ChatManager.
     * A função lida com a lógica de checagem do SimpleBar.
     */
    const chatContainer = document.getElementById('chat-scroll-container');
    if (chatContainer) {
        initializeChatSafely(chatContainer);
    }

    (function() {
        document.querySelectorAll('.js-notification-content').forEach(container => {
            const btn = container.querySelector('.js-expand-btn');
            const text = container.querySelector('.js-text-container');

            if (btn && text) {
                btn.addEventListener('click', () => {
                    const isExpanded = container.getAttribute('data-expanded') === 'true';
                    
                    if (isExpanded) {
                        text.style.maxHeight = '2.5rem'; // Equivale a max-h-10
                        btn.textContent = '...Ler mais';
                    } else {
                        text.style.maxHeight = text.scrollHeight + 'px';
                        btn.textContent = 'Ver menos';
                    }
                    
                    container.setAttribute('data-expanded', !isExpanded);
                });
            }
        });
    })();

    (function() {
        const btn = document.getElementById('notification-button');
        const panel = document.getElementById('notification-panel');

        if (btn && panel) {
            btn.addEventListener('click', (e) => {
                e.stopPropagation();
                panel.classList.toggle('hidden');
                // Aqui você poderia disparar o fetch para carregar a lista de notificações
            });

            document.addEventListener('click', (e) => {
                if (!panel.contains(e.target)) panel.classList.add('hidden');
            });
        }
    })();

(function() {
    const form = document.querySelector('.js-form-auto-submit');
    if (!form) return;

    let saveTimeout = null;
    let countdownInterval = null;
    let countdownSeconds = 5;
    let toast = null;
    let lastChangedField = null;
    let isRollingBack = false;

    const initial = new Map();
    const fields = form.querySelectorAll('select, input, textarea');
    
    fields.forEach(el => {
        const val = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value;
        initial.set(el, val);
    });

    const AutoSaveToast = {
        show: () => {
            AutoSaveToast.removeOnly();
            
            toast = document.createElement('div');
            toast.className = 'fixed bottom-5 right-5 bg-zinc-900 text-white px-4 py-3 rounded-xl shadow-2xl flex items-center gap-4 z-[9999] border border-zinc-800 animate-in fade-in slide-in-from-bottom-4';
            toast.innerHTML = `
                <div class="flex flex-col">
                    <span class="text-[10px] font-black uppercase tracking-widest text-indigo-400">Auto-Save</span>
                    <span class="text-sm font-medium">Salvando em <strong class="text-indigo-400">${countdownSeconds}</strong>s...</span>
                </div>
                <button type="button" class="bg-white/10 hover:bg-white/20 px-3 py-1 rounded-lg text-[11px] font-bold transition-colors cancel-btn">Cancelar</button>
            `;
            
            document.body.appendChild(toast);
            toast.querySelector('.cancel-btn').addEventListener('click', AutoSaveToast.cancel);
            AutoSaveToast.startCountdown();
        },

        startCountdown: () => {
            let remaining = countdownSeconds;
            countdownInterval = setInterval(() => {
                remaining--;
                if (toast) toast.querySelector('strong').textContent = remaining;
                if (remaining <= 0) {
                    clearInterval(countdownInterval);
                    form.submit();
                }
            }, 1000);
        },

        removeOnly: () => {
            if (toast) {
                toast.remove();
                toast = null;
            }
        },

        cancel: () => {
            clearTimeout(saveTimeout);
            clearInterval(countdownInterval);
            
            if (lastChangedField) {
                isRollingBack = true; // Ativa a trava
                const originalValue = initial.get(lastChangedField);
                
                if (lastChangedField.type === 'checkbox' || lastChangedField.type === 'radio') {
                    lastChangedField.checked = originalValue;
                } else {
                    lastChangedField.value = originalValue;
                }
                
                // Dispara o evento, mas a trava 'isRollingBack' vai impedir o loop
                lastChangedField.dispatchEvent(new Event('change', { bubbles: true }));
                
                isRollingBack = false; // Libera a trava
                lastChangedField = null;
            }

            AutoSaveToast.removeOnly();
        },

        trigger: (field) => {
            lastChangedField = field;
            AutoSaveToast.removeOnly(); // Limpa sem rollback para começar novo timer
            AutoSaveToast.show();
        }
    };

    const handleFieldChange = (e) => {
        // Se a mudança veio do cancelamento (rollback), ignore!
        if (isRollingBack) return;

        const el = e.currentTarget;
        const currentVal = (el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value;

        if (currentVal === initial.get(el)) {
            AutoSaveToast.removeOnly();
            clearTimeout(saveTimeout);
            clearInterval(countdownInterval);
            return;
        }

        if (el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT') {
            AutoSaveToast.trigger(el);
        } else {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => AutoSaveToast.trigger(el), 1000);
        }
    };

    fields.forEach(el => {
        const eventType = (el.type === 'checkbox' || el.type === 'radio' || el.tagName === 'SELECT') ? 'change' : 'input';
        el.addEventListener(eventType, handleFieldChange);
    });

    window.AutoSaveToast = AutoSaveToast;
})();

/*     (function() {
        const form = document.getElementById('payment-methods-form');
        if (!form) return;

        const toggle = form.querySelector('.js-online-payment-switch');
        const container = document.getElementById('gateway-selection-container');

        if (toggle && container) {
            toggle.addEventListener('change', function() {
                if (this.checked) {
                    container.classList.remove('hidden');
                    // Pequeno delay para animação de fade se desejar usar opacidade
                    container.style.opacity = '0';
                    setTimeout(() => { container.style.opacity = '1'; }, 10);
                } else {
                    container.classList.add('hidden');
                }
            });
        }
    })(); */

/*     (function() {
        const form = document.querySelector('.js-form-auto-submit');
        if (!form) return;

        let saveTimeout = null;
        let countdownInterval = null;
        let countdownSeconds = 10;
        let toast = null;

        // --- Helper Functions para Detecção de Mudança ---
        
        // Armazena o valor RAW (incluindo espaços) para comparação precisa com o estado inicial.
        const getInitialValue = (el) => {
            if (el.type === 'checkbox' || el.type === 'radio') return el.checked;
            return el.value ?? ''; // Retorna o valor bruto, sem trim.
        };

        // Verifica se o valor atual é diferente do valor inicial (incluindo espaços).
        const isChanged = (el) => getInitialValue(el) !== initial.get(el);

        // Verifica se o campo está vazio (considerando o trim).
        const isEmpty = (el) => (el.value ?? '').trim() === '';

        // --- Inicialização do Estado ---
        const initial = new Map();
        const fields = form.querySelectorAll(
            'select, input[type="text"], input[type="date"], input[type="time"], input[type="datetime-local"], textarea, input[type="checkbox"], input[type="radio"]'
        );
        fields.forEach((el) => initial.set(el, getInitialValue(el)));

        // --- Lógica do Toast e Auto-Save ---

        const AutoSaveToast = {
            show: (message = `Os dados serão salvos em (<strong>${countdownSeconds}</strong>)`) => {
                if (toast){
                        toast.remove();
                        toast = null;
                }
                toast = document.createElement('div');
                toast.className = 'auto-save-toast';
                toast.innerHTML = `
                    <span class="message">${message}</span>
                    <button class="cancel-btn" aria-label="Cancelar">✕</button>
                `;
                document.body.appendChild(toast);
                toast.querySelector('.cancel-btn').addEventListener('click', AutoSaveToast.cancel);
                AutoSaveToast.startCountdown();
            },

            updateCountdown: (seconds) => {
                if (toast) {
                    const strong = toast.querySelector('strong');
                    if (strong) strong.textContent = seconds;
                }
            },

            remove: () => {
                if (toast) {
                    toast.classList.add('fade-out');
               
                }
            },

            startCountdown: () => {
                let remaining = countdownSeconds;
                AutoSaveToast.updateCountdown(remaining);
                countdownInterval = setInterval(() => {
                    remaining--;
                    AutoSaveToast.updateCountdown(remaining);
                    if (remaining <= 0) {
                        clearInterval(countdownInterval);
                        AutoSaveToast.remove();
                        form.submit();
                    }
                }, 1000);
            },

            cancel: () => {
                clearTimeout(saveTimeout);
                clearInterval(countdownInterval);
                AutoSaveToast.remove();
            },

            trigger: () => {
                AutoSaveToast.cancel();
                AutoSaveToast.show();
            },

            debounceChange: () => {
                AutoSaveToast.cancel();
                saveTimeout = setTimeout(AutoSaveToast.trigger, 1500);
            },
        };

        const handleFieldChange = (e) => {
            const el = e.currentTarget;

            // Se o campo voltou ao estado inicial, cancele o auto-save pendente.
            if (!isChanged(el)) {
                AutoSaveToast.cancel();
                return;
            }

            // Se o campo mudou E é requerido E está vazio (ou seja, é inválido), cancele. Não salva estado inválido.
            if (el.required && isEmpty(el)) {
                AutoSaveToast.cancel();
                return;
            }
            
            // Se mudou e é um estado válido para salvar, inicie o debounce.
            // Usamos debounceChange para inputs de texto (tempo para digitação)
            // e trigger (imediato) para selects (mudança instantânea)
            if (el.tagName === 'SELECT') {
                AutoSaveToast.trigger();
            } else {
                AutoSaveToast.debounceChange();
            }
        };
        
        // Listeners para campos de input (debounce)
        form.querySelectorAll(
            'input[type="text"], input[type="date"], input[type="time"], input[type="datetime-local"], textarea'
        ).forEach((input) => {
            input.addEventListener('input', handleFieldChange);
        });

        // Listeners para selects e outros campos que disparam 'change' (imediato)
        form.querySelectorAll(
            'select, input[type="checkbox"], input[type="radio"]'
        ).forEach((input) => {
            input.addEventListener('change', handleFieldChange);
        });

        // Disponibiliza globalmente (mantido)
        window.AutoSaveToast = AutoSaveToast;
    })();
 */

    (() => {
        const container = document.getElementById("activity-timeline");
        if (!container) return;

        const button = container.querySelector('.timeline-toggle-button');
        const items = container.querySelectorAll('.timeline-collapsible-item');
        const showText = container.querySelector('.timeline-toggle-show');
        const hideText = container.querySelector('.timeline-toggle-hide');

        if (!button || items.length === 0) return;

        // Garante o estado inicial correto
        hideText.classList.add('hidden');
        showText.classList.remove('hidden');
        items.forEach(item => item.classList.add('hidden'));

        button.addEventListener('click', function() {
            const isHidden = showText.classList.contains('hidden') === false;

            items.forEach(item => {
                item.classList.toggle('hidden');
            });

            // Alterna textos de botão
            showText.classList.toggle('hidden');
            hideText.classList.toggle('hidden');
        });
    })();



    (function() {

        if (document.querySelectorAll('[data-options-display-name]') === 0) {
            return;
        }

    // Procura por todos os contêineres de seleção de opções na página
    document.querySelectorAll('[data-options-display-name]').forEach(container => {
        const selectedNameElement = container.querySelector('[data-selected-option-name]');
        const selectedNameDescriptionElement = container.querySelector('[data-selected-option-description]');
        const optionInputs = container.querySelectorAll('[data-option-value]');

        // Adiciona um ouvinte para o evento de mudança em cada opção
        optionInputs.forEach(input => {
            // Define o nome da opção inicial, se houver uma pré-selecionada.
            if (input.checked) {
                selectedNameElement.textContent = input.dataset.optionName;
                if (input.dataset.optionDescription) {
                    selectedNameDescriptionElement.textContent = input.dataset.optionDescription;
                }
            }

            // Ouve as mudanças para atualizar o texto.
            input.addEventListener('change', () => {
                selectedNameElement.textContent = input.dataset.optionName;
                if (input.dataset.optionDescription) {
                    selectedNameDescriptionElement.textContent = input.dataset.optionDescription;
                }
            });
        });
    });
    })();

    (function() {
        const categorySelect = document.querySelector('.form_category');
        const subcategorySelect = document.querySelector('.form_subcategory');

        if (!categorySelect || !subcategorySelect) {
            //console.warn('Subcategories dynamic JS: Selects de categoria/subcategoria não encontrados.');
            return;
        }

        // Para evitar URLs fixas no JS, pegamos a rota da API de um atributo data-* no HTML.
        const apiEndpoint = categorySelect.dataset.subcategoriesUrl;
        if (!apiEndpoint) {
            console.error('O atributo data-subcategories-url não foi definido no select de categoria.');
            return;
        }

        // Função para carregar subcategorias
        async function loadSubcategories(selectedCategory, initialSubcategoryValue = null) {
            subcategorySelect.innerHTML = '<option value="">Carregando...</option>';
            subcategorySelect.disabled = true;

            if (!selectedCategory) {
                subcategorySelect.innerHTML = '<option value="">Selecione uma categoria primeiro</option>';
                return;
            }

            try {
                const response = await fetch(`${apiEndpoint}/${selectedCategory}`);
                const subcategories = await response.json();

                subcategorySelect.innerHTML = '<option value="">Selecione uma subcategoria...</option>';
                subcategories.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.value;
                    option.textContent = item.label;
                    if (initialSubcategoryValue && item.value === initialSubcategoryValue) {
                        option.selected = true;
                    }
                    subcategorySelect.appendChild(option);
                });

                subcategorySelect.disabled = false;
            } catch (error) {
                subcategorySelect.innerHTML = '<option value="">Erro ao carregar subcategorias</option>';
                console.error('Erro ao buscar subcategorias:', error);
            }
        }

        // Inicializa subcategorias se uma categoria já estiver selecionada (para edição)
        const initialCategoryValue = categorySelect.value;
        const initialSubcategoryValue = subcategorySelect.value; // Pega o valor inicial da subcategoria
        if (initialCategoryValue) {
            loadSubcategories(initialCategoryValue, initialSubcategoryValue);
        } else {
            subcategorySelect.innerHTML = '<option value="">Selecione uma categoria primeiro</option>';
            subcategorySelect.disabled = true;
        }

        categorySelect.addEventListener('change', function () {
            loadSubcategories(this.value);
        });
    })();

    (function() {
        const collections = document.querySelectorAll(".js-collection-holder");
        if (collections.length === 0) return;
        collections.forEach(holder => {
            const list = holder.querySelector(".js-collection-list");
            const addBtn = holder.querySelector(".js-collection-add");

            if (!addBtn || !addBtn.dataset.target) return;

            const maxItems = addBtn.dataset.max ? parseInt(addBtn.dataset.max) : null;

            // Helpers -------------------

            const getFieldName = (input) => {
                if (input.hasAttribute("data-color-name")) return "nome da cor";
                if (input.hasAttribute("data-color-picker")) return "código HEX";
                if (input.hasAttribute("data-size-name")) return "nome do tamanho";
                if (input.hasAttribute("data-size-abbreviation")) return "abreviação do tamanho";
                return "item";
            };

            const clearError = (input) => {
                input.classList.remove("border-red-500", "ring-red-500");
                const errorMsg = input.parentElement.querySelector(".js-error-message");
                if (errorMsg) errorMsg.remove();
            };

            const showError = (input, message) => {
                clearError(input);
                input.classList.add("border-red-500", "ring-red-500");

                const error = document.createElement("p");
                error.className = "js-error-message mt-1 w-25 text-[10px] text-red-500";
                error.textContent = message;
                input.parentElement.appendChild(error);
            };

            const validateInput = (input) => {
                clearError(input);
                
                // obrigatório
                if (input.hasAttribute("required") && input.value.trim() === "") {
                    showError(input, `O campo ${getFieldName(input)} é obrigatório.`);
                    return false;
                }

                // duplicados
                const value = input.value.trim().toLowerCase();
                if (value !== "") {
                    const allInputs = list.querySelectorAll("[data-color-name], [data-color-picker], [data-size-name], [data-size-abbreviation]");
                    let count = 0;
                    allInputs.forEach(i => {
                        if (i.value.trim().toLowerCase() === value) count++;
                    });
                    if (count > 1) {
                        showError(input, `Já existe um item com este ${getFieldName(input)}.`);
                        return false;
                    }
                }

                return true;
            };

            const validateAllInputs = () => {
                let allValid = true;
                const inputs = list.querySelectorAll("[data-color-name], [data-color-picker], [data-size-name], [data-size-abbreviation]");
                inputs.forEach(input => {
                    if (!validateInput(input)) {
                        allValid = false;
                    }
                });
                return allValid;
            };

            const attachValidation = (input) => {
                input.addEventListener("blur", () => {
                    validateInput(input);
                    });
                input.addEventListener("input", () => {
                    validateInput(input);
                }); // tempo real
            };

            const updateAddButtonState = () => {
                if (maxItems !== null && list.children.length >= maxItems) {
                    addBtn.disabled = true;
                } else {
                    addBtn.disabled = false;
                }
            };

            // Remoção inicial -------------------
            holder.querySelectorAll(".js-collection-remove").forEach(btn => {
                btn.addEventListener("click", () => {
                    btn.closest(".js-collection-item").remove();
                    updateAddButtonState();
                    clearAllErrors();
                });
            });

                // limpar erros
            const clearAllErrors = () => {
                const inputs = list.querySelectorAll("[data-color-name], [data-color-picker], [data-size-name], [data-size-abbreviation]");
                inputs.forEach(input => clearError(input));
            };

            // Adicionar -------------------
            addBtn.addEventListener("click", () => {
                clearAllErrors();
                // validar todos os existentes antes
                if (!validateAllInputs()) {
                    return; // bloqueia adicionar se houver inválidos
                }

                if (maxItems !== null && list.children.length >= maxItems) return;

                const prototype = holder.dataset.prototype;
                const index = holder.dataset.index || list.children.length;
                const newFormHtml = prototype.replace(/__name__/g, index);
                holder.dataset.index = parseInt(index) + 1;

                const tempDiv = document.createElement("div");
                tempDiv.innerHTML = newFormHtml.trim();
                const newElement = tempDiv.firstChild;

                //list.appendChild(newElement);
                // Adicionar item antes do ultimo elemento
                const lastElement = list.lastElementChild;
                if (lastElement) {  
                    list.insertBefore(newElement, lastElement);
                } else {
                    list.appendChild(newElement);
                }

                // Inicializa as máscaras de centavos
                if (window.initNumericMasks) {
                    window.initNumericMasks(newElement);
                }

                // Inicializa as validações de Regex (Pattern)
                if (window.initPatternValidations) {
                    window.initPatternValidations(newElement);
                }
                
                // botão remover
                const removeBtn = newElement.querySelector(".js-collection-remove");
                if (removeBtn) {
                    removeBtn.addEventListener("click", () => {
                        newElement.remove();
                        updateAddButtonState();
                        clearAllErrors();
                    });
                }

                // validação inputs
                const inputs = newElement.querySelectorAll("[data-color-name], [data-color-picker], [data-size-name], [data-size-abbreviation]");
                inputs.forEach(input => attachValidation(input));

                updateAddButtonState();
            });

            updateAddButtonState();
        });
    })();

    /**
     * Analisa uma string de número formatada para um valor float, 
     * removendo separadores de milhares e tratando a vírgula como decimal.
     * @param {string} value A string com o número formatado.
     * @param {string} locale O locale a ser usado para a formatação (ex: 'pt-BR').
     * @returns {number} O valor numérico analisado.
     */
    function parseLocaleFloat(value, locale = 'pt-BR') {
        if (typeof value !== 'string') {
            return NaN;
        }
        
        // Remove todos os separadores de milhares (ponto)
        const sanitizedValue = value.replace(/\./g, '');

        // Substitui a vírgula pelo ponto decimal
        const normalizedValue = sanitizedValue.replace(',', '.');

        return parseFloat(normalizedValue);
    }

    (function () {

        if (document.querySelectorAll('.js-order-item-quantity-container').length === 0) {
            return;
        }

    // Itera sobre todos os inputs de quantidade customizáveis
    document.querySelectorAll('.js-order-item-quantity-container').forEach(container => {

        //const id = select.id.replace('quantity-select-', '');
        const customQuantityContainer = container.querySelector(`.js-custom-quantity-container`);
        const quantitySelect = container.querySelector(`el-select.js-quantity-select`);

        // Pega os elementos relacionados
        const customQuantityInput = customQuantityContainer.querySelector(`.js-custom-quantity-input`);
        const feedbackDiv = customQuantityContainer.querySelector(`.js-custom-quantity-feedback`);

        // Pega o botão de envio
        const submitBtn = container.closest('form').querySelector('button[type="submit"]');

        // Verifica se todos os elementos necessários existem
        if (!customQuantityContainer || !customQuantityInput || !feedbackDiv || !quantitySelect) {
            return;
        }
        
        // Pega os valores min/max diretamente dos atributos data-
        const min = parseFloat(customQuantityInput.getAttribute('data-min'));
        const max = parseFloat(customQuantityInput.getAttribute('data-max'));
        
        // Determina a unidade e o tipo (unidade ou kg)
        const isKilogram = customQuantityInput.getAttribute('data-unit-type') === 'kilogram';
        const unitLabel = isKilogram ? 'kg' : 'unidades';

        const getValue = () => {
            // Tenta pegar do componente raiz, se não, pega do seu selectedcontent
            return quantitySelect.value || quantitySelect.getAttribute('data-value') || 
                quantitySelect.querySelector('el-selectedcontent').getAttribute('data-value');
        };

        const syncCustomVisibility = () => {
            const value = getValue();
            if (value === 'custom') {
                customQuantityContainer.classList.remove('hidden');
            } else {
                customQuantityContainer.classList.add('hidden');
            }
        };

        quantitySelect.addEventListener('change', e => {
            setTimeout(syncCustomVisibility, 10);
            if (e.target.value === 'custom') {
                customQuantityInput.focus();
            } else {
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-50');
                    customQuantityInput.value = min.toLocaleString('pt-BR');
                }
            }
        });

        syncCustomVisibility();

        var numericFormat = null;

        if (isKilogram) {
            numericFormat = new NumericFormat(customQuantityInput, {
                prefix: '',
                suffix: ' kg',
                centsSeparator: ',',
                thousandsSeparator: '.',
                centsLimit: 3
            });
        } else {
            numericFormat = new NumericFormat(customQuantityInput, {
                prefix: '',
                suffix: ' un',
                centsSeparator: '',   // sem separador de decimais
                thousandsSeparator: '.', // ainda pode usar separador de milhar
                centsLimit: 0,        // sem casas decimais
                leadingZero: false,
            });
        }

        customQuantityInput.addEventListener('numberformatchange', () => {
            let rawValue = numericFormat.get(); 
            const value = parseLocaleFloat(rawValue);
            // Limpa erros anteriores
            feedbackDiv.textContent = '';
            
            let errorMessage = '';

            if (isNaN(value) || rawValue === '') {
                errorMessage = `Por favor, digite um número válido.`;
            } else {
                // Arredondamento para evitar imprecisão de float no JS (ex: 0.1 + 0.2)
                const roundedValue = isKilogram ? parseFloat(value.toFixed(3)) : Math.floor(value);
                
                if (roundedValue < min) {
                    errorMessage = `A quantidade mínima é de ${min.toLocaleString('pt-BR')} ${unitLabel}.`;
                } else if (roundedValue > max) {
                    errorMessage = `A quantidade máxima é de ${max.toLocaleString('pt-BR')} ${unitLabel}.`;
                }else{
                    errorMessage = '';
                }
            }

            if (errorMessage) {
                customQuantityInput.classList.remove('!focus:ring-indigo-300');
                customQuantityInput.classList.add('!border-red-500', '!focus:ring-red-500');
                feedbackDiv.textContent = errorMessage;
            } else {
                customQuantityInput.classList.remove('!border-red-500', '!focus:ring-red-500');
                customQuantityInput.classList.add('!focus:ring-indigo-300');
            }

            if (submitBtn) {
                submitBtn.disabled = !!errorMessage;
                submitBtn.classList.toggle('opacity-50', !!errorMessage);
            }
        });
    });
    })();

(function () {
  const unitTypeSelect = document.querySelector(".js-unit-type-select");
  if (!unitTypeSelect) return;

  const labels = document.querySelectorAll(
    ".js-quantity-available-label, .js-min-quantity-label, .js-max-quantity-label"
  );

  const inputs = document.querySelectorAll(
    ".js-min-quantity-input, .js-max-quantity-input, .js-quantity-available-input"
  );

  // Salva o texto original das labels
  labels.forEach(label => {
    if (!label.dataset.original) {
      label.dataset.original = label.textContent.trim();
    }
  });

  /**
   * Converte valor formatado para número puro
   * "1.000,500 kg" -> 1000.5
   * "10 un" -> 10
   */
  function parseNumericValue(value) {
    if (!value) return 0;

    let clean = value
      .replace(/[^\d.,]/g, '') // remove tudo exceto números, ponto e vírgula
      .replace(/\./g, '')      // remove separador de milhar
      .replace(',', '.');      // vírgula vira decimal

    return parseFloat(clean) || 0;
  }

  function applyNumericFormat(input, type) {
    if (!input) return;

    const config =
      type === "unit"
        ? { suffix: " un", thousandsSeparator: ".", centsLimit: 0 }
        : { suffix: " kg", thousandsSeparator: ".", centsSeparator: ",", centsLimit: 3 };

    new NumericFormat(input, { prefix: "", ...config });

    const feedbackEl = document.getElementById(input.id + "_feedback");

    input.addEventListener("blur", () => {
      if (!feedbackEl) return;

      const limits = JSON.parse(input.dataset.limit || "{}");
      const currentLimits = type === "unit" ? limits.unit : limits.kilogram;
      if (!currentLimits) return;

      const rawValue = parseNumericValue(input.value);

      // Para kg, converte para gramas antes de comparar
      const valueToCompare =
        type === "kilogram" ? Math.round(rawValue * 1000) : rawValue;

      let error = "";

        if (valueToCompare > currentLimits.max) {
        error =
            type === "kilogram"
            ? `O valor não deve ser maior que ${(currentLimits.max / 1000).toLocaleString("pt-BR")} kg.`
            : `O valor não deve ser maior que ${currentLimits.max} un.`;
        } else if (valueToCompare < currentLimits.min) {
        error =
            type === "kilogram"
            ? `O valor mínimo é ${(currentLimits.min / 1000).toLocaleString("pt-BR")} kg.`
            : `O valor mínimo é ${currentLimits.min} un.`;
        }

      if (error) {
        feedbackEl.textContent = error;
        input.classList.add("!border-red-500", "focus:ring-red-500/20");
        input.classList.remove("focus:border-indigo-500", "focus:ring-indigo-500/20");
      } else {
        feedbackEl.textContent = "";
        input.classList.remove("!border-red-500", "focus:ring-red-500/20");
        input.classList.add("focus:border-indigo-500", "focus:ring-indigo-500/20");
      }
    });
  }

  function updateUI() {
    const unitType = unitTypeSelect.value;

    // Atualiza labels
    labels.forEach(label => {
      label.textContent = label.dataset.original + (unitType === "unit" ? " (un)" : " (kg)");
    });

    // Aplica formatação e validação
    inputs.forEach(input => applyNumericFormat(input, unitType));
  }

  updateUI();
  unitTypeSelect.addEventListener("change", updateUI);
})();


    (function() {
  const textareas = document.querySelectorAll("textarea[data-autoresize]");
  if (textareas.length === 0) {
    return;
  }


  textareas.forEach(el => {
    const maxRows = parseInt(el.dataset.maxRows || "0", 10);
    const lineHeight = parseInt(window.getComputedStyle(el).lineHeight, 10) || 20;
    const maxHeight = maxRows ? maxRows * lineHeight + 16 : null; // 16 = padding vertical aprox.

    function resize() {
      el.style.overflowY = "hidden";
      el.style.height = "auto";

      if (maxHeight && el.scrollHeight > maxHeight) {
        el.style.height = maxHeight + "px";
        el.style.overflowY = "auto"; // ativa scroll quando passa do limite
      } else {
        el.style.height = el.scrollHeight + "px";
      }
    }

    // init + listener
    resize();
    el.addEventListener("input", resize);
  });
    })();

    (() => {
        const forms = document.querySelectorAll('.js-form-weekday-hours');
        if (forms.length === 0) {
            return;
        }

        const HOUR_TYPES = {
            SELECTED_TIME: '0',
            FULL_TIME: '1',
            SCHEDULING: '2',
        };

        forms.forEach(form => {
            const hourTypeSelect = form.querySelector('.js-hour-type');
            const dayContainerElements = form.querySelectorAll('.js-day-container');

            // Funções internas para gerenciar os elementos de CADA formulário
            function manageHours() {
                const hourType = hourTypeSelect.value;

                dayContainerElements.forEach(dayContainer => {
                    const hourStartElement = dayContainer.querySelector('.js-opening-time');
                    const hourEndElement = dayContainer.querySelector('.js-closing-time');
                    const hourEnabledElement = dayContainer.querySelector('.js-hour-enabled');
                    const hourEnabledElementText = dayContainer.querySelector('.js-hour-enabled-text');
                    const additionalContainer = dayContainer.querySelector('.js-additional-hour-container');
                    const addHourButton = dayContainer.querySelector('.js-add-hour');
                    const additionalTimeSaved = dayContainer.querySelector('.js-additional-time-saved');
                    
                    // Lógica de show/hide baseada no hourType
                    if (hourType === HOUR_TYPES.SELECTED_TIME) {
                        enableHourFields(hourStartElement, hourEndElement);
                        hideAdditionalContainer(addHourButton, additionalContainer, false);
                    } else {
                        disableHourFields(hourStartElement, hourEndElement);
                        hideAdditionalContainer(addHourButton, additionalContainer, true);
                    }
                    
                    updateHourEnabledText(hourEnabledElement, hourEnabledElementText, additionalContainer, addHourButton);
                    
                    // Se for SELECTED_TIME e o horário adicional estiver marcado, exibe o container
                    if (hourType === HOUR_TYPES.SELECTED_TIME && additionalTimeSaved.checked) {
                        showAdditionalContainer(addHourButton, additionalContainer);
                    } else {
                        // Garante que o adicional está escondido se não for o tipo correto
                        hideAdditionalContainer(addHourButton, additionalContainer, true);
                    }
                });
            }
            
            // --- Funções Auxiliares (movidas para dentro do loop para encapsulamento) ---
            function showAdditionalContainer(addHourButton, additionalContainer) {
                additionalContainer.style.display = 'block';
                addHourButton.style.display = 'none';
            }

            function hideAdditionalContainer(addHourButton, additionalContainer, hideAddHourButton = true) {
                additionalContainer.style.display = 'none';
                addHourButton.style.display = hideAddHourButton ? 'none' : 'inline-flex';
            }

            function updateHourEnabledText(hourEnabledElement, hourEnabledElementText, additionalContainer, addHourButton) {
                const hourType = hourTypeSelect.value;
                
                if (hourEnabledElement.checked) {
                    if (hourType === HOUR_TYPES.SELECTED_TIME) {
                        hourEnabledElementText.textContent = "Aberto";
                        hideAdditionalContainer(addHourButton, additionalContainer, false);
                    } else {
                        hourEnabledElementText.textContent = hourType === HOUR_TYPES.FULL_TIME ? "Aberto 24 horas" : "Somente com hora marcada";
                        hideAdditionalContainer(addHourButton, additionalContainer, true);
                    }
                } else {
                    hourEnabledElementText.textContent = "Fechado";
                    hideAdditionalContainer(addHourButton, additionalContainer, true);
                }
            }
            
            function enableHourFields(hourStartElement, hourEndElement) {
                hourStartElement.disabled = false;
                hourEndElement.disabled = false;
            }

            function disableHourFields(hourStartElement, hourEndElement) {
                hourStartElement.disabled = true;
                hourEndElement.disabled = true;
            }

            // --- Adicionando Event Listeners para este formulário específico ---
            hourTypeSelect.addEventListener('change', manageHours);
            
            dayContainerElements.forEach(dayContainer => {
                const hourEnabledElement = dayContainer.querySelector('.js-hour-enabled');
                const hourEnabledElementText = dayContainer.querySelector('.js-hour-enabled-text');
                const additionalContainer = dayContainer.querySelector('.js-additional-hour-container');
                const addHourButton = dayContainer.querySelector('.js-add-hour');
                const closeButton = dayContainer.querySelector('.js-close-additional-container');

                addHourButton.addEventListener('click', () => showAdditionalContainer(addHourButton, additionalContainer));
                closeButton.addEventListener('click', () => hideAdditionalContainer(addHourButton, additionalContainer, false));
                hourEnabledElement.addEventListener('change', () => updateHourEnabledText(hourEnabledElement, hourEnabledElementText, additionalContainer, addHourButton));
                
                // Inicializa o estado dos elementos
                updateHourEnabledText(hourEnabledElement, hourEnabledElementText, additionalContainer, addHourButton);
            });
            
            // Chamada inicial para configurar o formulário
            manageHours();
        });
   })();

    // Formulario em etapas
    (() => {
        const steps = Array.from(document.querySelectorAll('.step'));
        if (!steps.length) return;

        let currentStepIndex = steps.findIndex(step => step.classList.contains('active'));
        if (currentStepIndex === -1) currentStepIndex = 0; // Garante que a primeira etapa é ativa se nenhuma for marcada

        function showStep(index) {
            const currentStep = steps[currentStepIndex];
            const nextStep = steps[index];

            // Validação de inputs da etapa atual antes de avançar
            if (index > currentStepIndex) { // Apenas valida se estiver avançando
                const inputs = currentStep.querySelectorAll('input, textarea, select');
                let isValid = true;
                inputs.forEach(input => {
                    // A validação HTML5 checkValidity() é útil aqui
                    if (!input.checkValidity()) {
                        input.classList.add('border-red-500', 'ring-red-500'); // Tailwind para erro
                        isValid = false;
                    } else {
                        input.classList.remove('border-red-500', 'ring-red-500');
                    }
                });

                if (!isValid) {
                    // Se não for válido, não avança e pode exibir uma mensagem de erro geral
                    // (As mensagens de erro específicas dos campos são geradas pelo Symfony)
                    return;
                }
            }

            // Esconde a etapa atual
            currentStep.classList.remove('active');
            currentStep.style.opacity = 0;

            // Espera o fade-out terminar, então esconde o display e mostra a próxima etapa
            setTimeout(() => {
                currentStep.style.display = 'none';

                // Exibe e inicia o fade-in na nova etapa
                nextStep.style.display = 'block';
                setTimeout(() => {
                    nextStep.classList.add('active');
                    nextStep.style.opacity = 1;
                    currentStepIndex = index;
                }, 10);
            }, 300); // Tempo da transição (deve bater com o CSS)
        }

        // Botão "Próximo"
        document.querySelectorAll('.next-step').forEach(button => {
            button.addEventListener('click', function () {
                if (currentStepIndex < steps.length - 1) {
                    showStep(currentStepIndex + 1);
                }
            });
        });

        // Botão "Voltar"
        document.querySelectorAll('.prev-step').forEach(button => {
            button.addEventListener('click', function () {
                if (currentStepIndex > 0) {
                    showStep(currentStepIndex - 1);
                }
            });
        });

        // Inicializa estilos de visibilidade (garante que apenas a primeira etapa é visível ao carregar)
        steps.forEach((step, index) => {
            if (index !== currentStepIndex) {
                step.style.display = 'none';
                step.style.opacity = 0;
            } else {
                step.style.display = 'block'; // Garante que a etapa inicial esteja visível
                step.classList.add('active');
                step.style.opacity = 1;
            }
        });
    })();

    (function() {
        // Encontra todos os formularios de mapa na página.
        const forms = document.querySelectorAll('.js-form-with-map');
        if (forms.length === 0) {
            return;
        }

        // Itera sobre cada contêiner para inicializar o mapa e o seletor.
        forms.forEach(form => {
            const stateSelect = form.querySelector('.js-state-select');
            const citySelect = form.querySelector('.js-city-select');
            const mapElement = form.querySelector('.js-form-map');
            // Obter valor do atributo name oi id do form
            const formId = form.id || form.name;
            if (!mapElement || !stateSelect || !citySelect || !formId) {
                console.warn(`Ignorando a inicialização do mapa para um formulário devido à ausência de elementos. ID/Nome do formulário: ${form.id || form.name}`);
                return;
            }
            // Inicializa o seletor de cidade
            const citySelectorInstance = citySelector(window.statesAndCities, stateSelect, citySelect, formId);
            citySelectorInstance.init(stateSelect.value, citySelect.value);

            // Inicializa o Google Maps
            initializeGoogleMaps(mapElement, form, citySelectorInstance, formId);
        });
    })();

    (function() {
        const toasts = document.querySelectorAll('.js-flash-toast');
        if (toasts.length === 0) return;

        toasts.forEach(toast => {
            let timeoutId;
            const closeButton = toast.querySelector('.close-toast');

            // Função para remover com animação
            const dismiss = () => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateX(20px)'; // Leve deslize para a direita
                setTimeout(() => toast.remove(), 300); // Aguarda o tempo da transição CSS
            };

            // Inicia o timer
            const startTimer = () => {
                timeoutId = setTimeout(dismiss, 5000);
            };

            // Pausa o timer quando o mouse entra no toast
            toast.addEventListener('mouseenter', () => clearTimeout(timeoutId));
            // Reinicia o timer quando o mouse sai
            toast.addEventListener('mouseleave', startTimer);

            // Ação do botão fechar
            if (closeButton) {
                closeButton.addEventListener('click', dismiss);
            }

            // Estilo inicial para transição
            toast.style.transition = 'all 0.3s ease-out';
            
            startTimer();
        });
    })();

    (function() {
        const header = document.querySelector('.js-header'); 

        if (!header) {
            return;
        }

        // Função para adicionar ou remover a sombra
        function toggleShadow() {
            if (window.scrollY > 30) {
                header.classList.add('shadow-sm');
                header.classList.add('border-b', 'border-gray-200', 'dark:border-gray-700');
            } else {
                header.classList.remove('shadow-sm');
                header.classList.remove('border-b', 'border-gray-200', 'dark:border-gray-700');
            }
        }

        // Adiciona o listener para o evento de rolagem
        window.addEventListener('scroll', toggleShadow);
        
        // Chama a função uma vez no início para verificar a posição inicial
        toggleShadow();
    })();

/*     (function() {

        const form = document.querySelector('.js-form-image');
        if (!form) {
            return;
        }

        const fileInput = form.querySelector('.js-file-upload');
        const submitBtn = form.querySelector('.js-submit-btn');
        const deleteButton = form.querySelector('.js-delete-btn');
        const deleteCheckbox = form.querySelector('.js-delete-checkbox');

        // Função para atualizar o estado do botão "Salvar"
        function updateSubmitButtonState() {
            if (submitBtn){
                if (fileInput.files.length > 0) {
                    submitBtn.disabled = false;
                } else {
                    submitBtn.disabled = true;
                }
            }
        }

        // Adiciona o listener para o campo de arquivo
        fileInput.addEventListener('change', () => {
            updateSubmitButtonState();
        });

        // Adiciona o listener para o botão de deletar (se existir)
        if (deleteButton) {
            deleteButton.addEventListener('click', (e) => {
                e.preventDefault();
                // Marca o checkbox de exclusão e submete o formulário
                deleteCheckbox.checked = true;
                form.submit();
            });
        }

        // Atualiza o estado inicial do botão "Salvar"
        updateSubmitButtonState();
    })(); */


    // Switches personalizados
    (function () {
        const switches = document.querySelectorAll('.js-switch-input');
        if (switches.length === 0) {
            return;
        }
        // Itera sobre todos os switches na página
        switches.forEach(input => {
            // Função para atualizar a aparência visual do switch
            const updateSwitchAppearance = () => {
                const parentLabel = input.closest('label');
                const track = parentLabel.querySelector('.switch-track');
                const dot = parentLabel.querySelector('.dot');
                
                if (input.checked) {
                    // Ativa o estado visual
                    track.classList.add('bg-indigo-600');
                    track.classList.remove('bg-slate-200', 'dark:bg-slate-600');
                    dot.classList.add('translate-x-full');
                } else {
                    // Desativa o estado visual
                    track.classList.remove('bg-indigo-600');
                    track.classList.add('bg-slate-200', 'dark:bg-slate-600');
                    dot.classList.remove('translate-x-full');
                }
            };

            // Executa a função na carga inicial da página
            updateSwitchAppearance();

            // Adiciona o listener de evento para reagir às mudanças
            input.addEventListener('change', updateSwitchAppearance);
        });
    })();

    /**
     * Gerencia o tema claro/escuro da aplicação para teste no botao switch pois a preferencia e usada para a aplicação.
     **/
    (function () {
        const themeToggleBtn = document.querySelector('.js-theme-toggle');
        if (!themeToggleBtn) {
            return;
        }

        let isDark = document.documentElement.classList.contains('dark');

        /**
         * Aplica ou remove o tema escuro.
         * @param {boolean} dark Indica se o tema escuro deve ser ativado.
         */
        function applyTheme(dark) {
            isDark = dark;
            if (isDark) {
                document.documentElement.classList.remove('light');
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
                document.documentElement.classList.add('light');
            }
        }
        // Adiciona o listener de clique para alternar o tema
        themeToggleBtn.addEventListener('click', () => {
            applyTheme(!isDark);
        });
    })();
    
/**
 * Módulo para copiar texto via Clipboard API e trocar ícone Lucide (Symfony UX Icon).
 */
var dataCopy = (function () {
  'use strict';

  async function copyTextToClipboard(text) {
    // Requer HTTPS (ou localhost)
    if (!navigator.clipboard || !window.isSecureContext) {
      console.error('Clipboard API indisponível (precisa de HTTPS ou localhost).');
      return false;
    }

    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch (err) {
      console.error('Erro ao copiar:', err);
      return false;
    }
  }

  function rerenderLucide(container) {
    // Se Lucide estiver global (muito comum), ele re-renderiza os SVGs
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons({ root: container });
    }
  }

  function setFeedback(button, isSuccess) {
    const svg = button.querySelector('svg');

    if (!svg) {
      console.error('SVG do ícone não encontrado dentro do botão [data-copy].');
      return;
    }

    // Lucide costuma usar nomes SEM "lucide:"
    const current = svg.getAttribute('data-lucide') || 'copy';

    if (!button.dataset.originalIcon) {
      button.dataset.originalIcon = current;
    }

    const originalIcon = button.dataset.originalIcon;
    const successIcon = 'check-circle';

    if (isSuccess) {
      svg.setAttribute('data-lucide', successIcon);
      rerenderLucide(button);

      button.classList.add('text-green-600', 'dark:text-green-400');
      button.classList.remove('text-gray-400', 'hover:text-indigo-600', 'dark:hover:text-indigo-400');

      button.disabled = true;              // ✅ bloqueia clique do jeito certo
      button.dataset.copyLocked = '1';     // ✅ trava lógica também
    } else {
      svg.setAttribute('data-lucide', originalIcon);
      rerenderLucide(button);

      button.classList.remove('text-green-600', 'dark:text-green-400');
      button.classList.add('text-gray-400', 'hover:text-indigo-600', 'dark:hover:text-indigo-400');

      button.disabled = false;
      delete button.dataset.copyLocked;
    }
  }

  async function handleCopyClick(event) {
    const button = event.currentTarget;

    if (button.dataset.copyLocked === '1') return;

    const text = button.getAttribute('data-copy');
    if (!text) return;

    const success = await copyTextToClipboard(text);

    if (success) {
      setFeedback(button, true);
      setTimeout(() => setFeedback(button, false), 2000);
    } else {
      // opcional: feedback de erro
      console.warn('Cópia falhou.');
    }
  }

  function initialize() {
    document.querySelectorAll('[data-copy]').forEach((button) => {
      button.addEventListener('click', handleCopyClick);
      button.style.cursor = 'pointer';
    });
  }

  initialize();

  return { copy: copyTextToClipboard };
})();



    // Função para rolar suavemente até o elemento e ajustar a posição
    function smoothScrollTo(element, offset, timeDuration = 1200) {
        const elementPosition = element.getBoundingClientRect().top + window.pageYOffset;
        const targetPosition = elementPosition - offset;
        const startPosition = window.pageYOffset;
        const distance = targetPosition - startPosition;
        const duration = timeDuration;
        let startTime = null;

        function animation(currentTime) {
            if (startTime === null) startTime = currentTime;
            const timeElapsed = currentTime - startTime;
            const run = ease(timeElapsed, startPosition, distance, duration);
            window.scrollTo(0, run);
            if (timeElapsed < duration) requestAnimationFrame(animation);
        }

        function ease(t, b, c, d) {
            t /= d / 2;
            if (t < 1) return c / 2 * t * t + b;
            t--;
            return -c / 2 * (t * (t - 2) - 1) + b;
        }

        requestAnimationFrame(animation);
    }

    /**
     * @file Scroll to Top Button
     */
    (function() {
        const button = document.getElementById('scrollToTopBtn');
        if (!button) {
            return;
        }

        // Mostra/esconde o botão com base na posição da rolagem
        window.addEventListener('scroll', () => {
            if (window.scrollY > 300) {
                button.classList.add('opacity-100', 'pointer-events-auto');
            } else {
                button.classList.remove('opacity-100', 'pointer-events-auto');
            }
        });

        // Adiciona o evento de clique para rolar ao topo
        button.addEventListener('click', () => {
            smoothScrollTo(document.body, 0, 1000);
        });
    })();

    /**
     * @file Smooth Scroll and Highlight
     * @description Este script permite rolar suavemente até um elemento específico na página, 
     * cujo ID é fornecido como um parâmetro na URL, e ajustar a posição do elemento para 
     * considerar a altura de uma barra de navegação fixa.
     *
     * O script obtém o valor do parâmetro 'highlight' da URL e, se esse parâmetro corresponder 
     * a um ID de elemento presente na página, rola suavemente até esse elemento quando a 
     * página é carregada.
     * 
     * @example
     * URL: https://www.exemplo.com/pagina?highlight=meuElemento
     * HTML:
     * <div id="meuElemento">Conteúdo a ser destacado</div>
     *
     * @version 1.0.0
     * @date 2024-06-16
     */
    (function(){
        // Seleciona todos os elementos com o atributo data-highlight
        const elements = document.querySelectorAll('[data-highlight]');

        // Adiciona o evento de clique a cada elemento
        elements.forEach(element => {
            element.addEventListener('click', function(event) {
                event.preventDefault(); // Evita o comportamento padrão do clique

                // Obtém o valor do atributo data-highlight
                const targetId = element.getAttribute('data-highlight');
                // Seleciona o elemento alvo pelo ID
                const targetElement = document.getElementById(targetId);

                if (targetElement) {
                    // Chama a função smoothScrollTo passando o elemento alvo e o offset desejado (ajuste o valor do offset conforme necessário)
                    smoothScrollTo(targetElement, 100); // Offset de 100 pixels
                }
            });
        });
    })();
    var scroll__Id = (function() {
        // Função para obter o parâmetro da URL
        function getQueryParam(param) {
            const urlParams = new URLSearchParams(window.location.search);
            return urlParams.get(param);
        }
        // Obter o ID do parâmetro 'highlight' na URL
        const elementId = getQueryParam('highlight');

        if (elementId) {
            // Localizar o elemento na página
            const element = document.getElementById(elementId);

            if (element) {
                // Esperar que o DOM esteja completamente carregado antes de rolar
                window.addEventListener("load", function() {
                    // Rolar a página suavemente até a posição do elemento ajustando pela altura da navbar fixa
                    smoothScrollTo(element, 80); // Ajustar a posição para considerar a navbar fixa
                });
            }
        }
    })();

    /**
     * Lógica de Confirmação de Submissão de Formulário
     * * Procura por qualquer formulário na página que tenha o atributo 'data-confirm'
     * e adiciona um diálogo de confirmação antes de o submeter.
     * Isto evita o uso de JavaScript inline (onsubmit) e é compatível com CSP.
     */
    (function() {
        // Seleciona todos os formulários que têm o nosso atributo especial
        const formsToConfirm = document.querySelectorAll('form[data-confirm]');
        if(!formsToConfirm){
            return;
        }

        formsToConfirm.forEach(form => {
            form.addEventListener('submit', function (event) {
                // Previne a submissão imediata do formulário
                event.preventDefault();

                // Pega na mensagem de confirmação do atributo data-*
                const confirmationMessage = event.target.dataset.confirm;

                // Mostra o diálogo de confirmação do navegador
                if (window.confirm(confirmationMessage)) {
                    // Se o utilizador clicar em "OK", submete o formulário programaticamente.
                    event.target.submit();
                }
            });
        });
    })();



    /**
     * Validação de Inputs com Regex e Exibição de Tooltips
     *
     * Este script aplica validação personalizada a campos de formulário que possuem o atributo `data-pattern`.
     * A validação é feita utilizando uma expressão regular definida no atributo `data-pattern` e exibe 
     * feedback ao usuário durante a digitação.
     */
/*     (function () {
        const inputs = document.querySelectorAll('[data-pattern]');

        if (inputs.length === 0) {
            return;
        }
        inputs.forEach(input => {
            const patternData = JSON.parse(input.getAttribute('data-pattern'));
            const pattern = new RegExp(patternData.pattern);
            const message = patternData.message;
            const feedbackId = patternData['feedback-id'];
            const feedback = feedbackId ? document.getElementById(feedbackId) : null;
            //const initialValue = input.value.trim();
            const debounceDelay = 1000;

            let typingTimer = null;

            const showMessage = (text) => {
                if (feedback) {
                    feedback.innerText = text;
                    feedback.classList.remove('hidden');
                }
            };

            const hideMessage = () => {
                if (feedback) {
                    feedback.innerText = '';
                    feedback.classList.add('hidden');
                }
            };

            const applyValidStyles = (input) => {
                input.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');
                input.classList.add('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
            };

            const applyInvalidStyles = (input) => {
                input.classList.remove('border-gray-300', 'focus:border-indigo-500', 'focus:ring-indigo-500');
                input.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-500');
            };

            const validate = () => {
                const value = input.value.trim();
                //const hasChanged = value !== initialValue;

                if (value === '') {
                    input.setCustomValidity('');
                    hideMessage();
                    return;
                }

                clearTimeout(typingTimer);
                typingTimer = setTimeout(() => {
                    const isValid = pattern.test(value);

                    if (isValid) {
                        input.setCustomValidity('');
                        hideMessage();
                        applyValidStyles(input);
                    } else {
                        input.setCustomValidity(message);
                        showMessage(message);
                        applyInvalidStyles(input);
                    }
                }, debounceDelay);
            };

            input.addEventListener('input', validate);
            input.addEventListener('change', validate);
            input.addEventListener('focus', hideMessage);
        });

    })(); */



}

