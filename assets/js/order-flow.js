import { Toast } from './toast.js';
const OrderFlow = (function () {
    'use strict';

    const config = {
        selectors: {
            checkoutForm: '.js-checkout-form',
            paymentMethodsForm: '.js-payment-methods-form',
            logisticsForm: '.js-logistics-form',
            scheduleForm: '.js-schedule-form',

            // --- LOGÍSTICA ---
            logistic: {
                typeInput: '[data-logistic-type]',
                pickupAddress: '[data-pickup-address]',
                deliveryAddress: '[data-delivery-address]',
            },

            // --- AGENDAMENTO ---
            schedule: {
                title: '[data-schedule-title]',
                typeOption: '[data-schedule-type-option]',
                dayRadio: '[data-schedule-day]',
                dayLabel: '[data-schedule-day-label]',
                dayHour: '[data-schedule-day-hour]',
                hourTemplate: '[data-hour-item-template]',
                deliveryDesc: '[data-schedule-delivery-desc]',
                pickupDesc: '[data-schedule-pickup-desc]',
            },

            // --- PAGAMENTO ---
            payment: {
                method: 'data-payment-method'
            },

            // --- RESUMO ---
            summary: {
                shippingName: '[data-summary-shipping-name]',
                shippingValue: '[data-summary-shipping-value]',
                discountValue: '[data-summary-discount-value]',
                subtotalValue: '[data-summary-subtotal-value]',
                totalValue: '[data-summary-total-value]'
            },

            containers: {
                logistic: '[data-logistic-container]',
                logisticPickup: '[data-pickup-container]',
                logisticDelivery: '[data-delivery-container]',
                schedule: '[data-schedule-container]',
                scheduleDaysContainer: '[data-schedule-days-container]',
                scheduleHoursContainer: '[data-schedule-day-hours-container]',
                payment: '[data-payment-methods-container]',
                summary: '[data-checkout-summary]',
                notes: '[data-checkout-notes]',
            },
        },
    };

    // --- HELPERS INTERNOS ---

    function showSmooth(el) {
        if (!el) return;
        el.classList.remove('hidden');
        void el.offsetWidth;
        el.classList.add('opacity-100', 'translate-y-0');
        el.classList.remove('opacity-0', 'translate-y-2');
    }

    function hideSmooth(el) {
        if (!el || el.classList.contains('hidden')) return;
        el.classList.add('opacity-0', 'translate-y-2');
        el.classList.remove('opacity-100', 'translate-y-0');
        setTimeout(() => {
            if (el.classList.contains('opacity-0')) el.classList.add('hidden');
        }, 400);
    }

    function clearInputsRadios(container) {
        if (!container) return;
        container.querySelectorAll('input[type="radio"]').forEach(input => input.checked = false);
    }

    function formatCurrency(cents) {
        return new Intl.NumberFormat('pt-BR', {
            style: 'currency',
            currency: 'BRL'
        }).format(cents / 100);
    }

    // --- MÓDULOS ---

    const summary = {
        shippingName: document.querySelector(config.selectors.summary.shippingName),
        shippingValue: document.querySelector(config.selectors.summary.shippingValue),
        discountValue: document.querySelector(config.selectors.summary.discountValue),
        subtotalValue: document.querySelector(config.selectors.summary.subtotalValue),
        totalValue: document.querySelector(config.selectors.summary.totalValue),

        updateTotal() {
            const subtotal = parseInt(this.subtotalValue?.dataset.raw || 0);
            const shipping = parseInt(this.shippingValue?.dataset.raw || 0);
            const discount = parseInt(this.discountValue?.dataset.raw || 0);

            const totalCents = (subtotal + shipping) - discount;
            if (this.totalValue) {
                this.totalValue.dataset.raw = totalCents;
                this.totalValue.textContent = formatCurrency(totalCents);
            }
        }
    };

    const schedule = {
        title: document.querySelector(config.selectors.schedule.title),
        typeOptions: document.querySelectorAll(config.selectors.schedule.typeOption),
        dayRadios: document.querySelectorAll(config.selectors.schedule.dayRadio),
        hourTemplate: document.querySelector(config.selectors.schedule.hourTemplate),
        scheduleDaysContainer: document.querySelector(config.selectors.containers.scheduleDaysContainer),
        deliveryDesc: document.querySelector(config.selectors.schedule.deliveryDesc),
        pickupDesc: document.querySelector(config.selectors.schedule.pickupDesc),

        init() {
            if (!this.typeOptions.length) return;

            this.typeOptions.forEach(opt => {
                // Marcar o primeiro como checado
                if (opt === this.typeOptions[0] && !this.checked()) opt.checked = true;

                opt.addEventListener('change', (e) => {
                    if (e.target.value === 'immediate') {
                        hideSmooth(this.scheduleDaysContainer);
                        clearInputsRadios(this.scheduleDaysContainer);
                        this.updatePaymentAvailability(e.target);
                    } else {
                        showSmooth(this.scheduleDaysContainer);
                        // Obter primeiro dia
                        const firstDay = this.dayRadios[0];
                        if (firstDay) {
                            firstDay.checked = true;
                            this.renderHours();
                            this.updatePaymentAvailability(firstDay);
                        }
                    }
                });
            });

            this.dayRadios.forEach(input => {
                input.addEventListener('change', (e) => {
                    this.renderHours();
                    // Dispara a atualização ao trocar o dia
                    this.updatePaymentAvailability(e.target);
                });
            });

            // Trigger inicial para o tipo de agendamento (Imediato por padrão)
            const activeType = document.querySelector(config.selectors.schedule.typeOption + ':checked') || this.typeOptions[0];
            if (activeType) activeType.dispatchEvent(new Event('change'));

            let autoSelect = {
                day: null,
                hour: null,
                type: null,
            };

            const checkedType = this.checked();
            if (checkedType) {
                const data = checkedType.dataset.autoSelect;
                if (data) {
                    autoSelect = JSON.parse(data);
                }
            }

            this.renderHours(autoSelect.day, autoSelect.hour, autoSelect.type);
        },

        checked() {
            if (!this.typeOptions.length) return null;
            return Array.from(this.typeOptions).find(r => r.checked);
        },

        checkedDay() {
            if (!this.dayRadios.length) return null;
            return document.querySelector(config.selectors.schedule.dayRadio + ':checked');
        },

        checkedHour() {
            if (!this.hourTemplate) return null;
            return document.querySelector(config.selectors.schedule.dayHour + ':checked');
        },

        // Ler os datasets e disparar o filtro
        updatePaymentAvailability(input) {

            if (!input || !input.checked) return;

            const online = JSON.parse(input.dataset.onlinePayments || '[]');
            const local = JSON.parse(input.dataset.localPayments || '[]');

            paymentMethods.filter(online, local);
        },

        /**
         * Renderiza a lista de horários disponíveis baseada no dia e tipo de operação.
         * * @param {string|null} selectedDayDate  - Data no formato ISO (YYYY-MM-DD). Ex: "2026-03-26"
         * @param {string|null} selectedHour - Intervalo de tempo formatado. Ex: "17:00 - 19:00"
         * @param {string|null} hoursType    - Tipo de logística. Valores aceitos: "pickup" | "delivery"
         */
        renderHours(selectedDayDate = null, selectedHour = null, hoursType = null) {

            if (!this.hourTemplate) return;

            let selectedDay = null;

            // Tipo de horario
            let hoursTypeKey = null;
            if (!hoursType) {
                const activeLogistic = document.querySelector(config.selectors.logistic.typeInput + ':checked');
                const type = activeLogistic ? activeLogistic.value : 'delivery';
                hoursTypeKey = type === 'delivery' ? 'deliveryHours' : 'pickupHours';
            } else {
                hoursTypeKey = hoursType === 'delivery' ? 'deliveryHours' : 'pickupHours';
            }

            let firstAvailableDay = null;
            this.dayRadios.forEach(input => {
                const hoursForThisDay = JSON.parse(input.dataset[hoursTypeKey] || '[]');
                const dayCard = input.closest(config.selectors.schedule.dayLabel) || input.parentElement;

                if (hoursForThisDay.length === 0) {
                    dayCard.classList.add('hidden');
                    if (input.checked) input.checked = false;
                } else {
                    dayCard.classList.remove('hidden');
                    if (!firstAvailableDay) firstAvailableDay = input;
                }

                if (selectedDayDate && input.value === selectedDayDate) {
                    selectedDay = input;
                    input.checked = true;
                }

            });

            if (!selectedDay) {
                selectedDay = document.querySelector(config.selectors.schedule.dayRadio + ':checked') || firstAvailableDay;
                if (selectedDay && !selectedDay.checked) {
                    selectedDay.checked = true;
                    selectedDay.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }

            const hourContainer = document.querySelector(config.selectors.containers.scheduleHoursContainer);
            if (!hourContainer) return;

            const hours = JSON.parse(selectedDay?.dataset[hoursTypeKey] || '[]');

            hourContainer.style.opacity = '0.5';
            setTimeout(() => {
                hourContainer.innerHTML = '';
                if (hours.length === 0) {
                    hourContainer.innerHTML = '<p class="col-span-full text-xs text-zinc-500 text-center py-4 italic">Indisponível para esta data.</p>';
                } else {
                    const fragment = document.createDocumentFragment();

                    hours.forEach(hour => {
                        const isSelected = (selectedHour && selectedHour.trim() === hour.trim());
                        const checkedAttr = isSelected ? "checked='checked'" : '';

                        let rawHtml = this.hourTemplate.innerHTML
                            .replace(/__HOUR__/g, hour)
                            .replace(/checked="__CHECKED__"/g, checkedAttr);

                        const tempDiv = document.createElement('div');
                        tempDiv.innerHTML = rawHtml;
                        const item = tempDiv.firstElementChild;

                        if (isSelected) {
                            const input = item.querySelector('input');
                            if (input) input.checked = true;
                        }

                        fragment.appendChild(item);
                    });

                    hourContainer.appendChild(fragment);
                }
                hourContainer.style.opacity = '1';
            }, 100);
        }
    };

    const paymentMethods = {
        radios: document.querySelectorAll(`[${config.selectors.payment.method}]`),
        init() {
            if (!this.radios.length) return;
            // Verificar se ja existe um checado
            if (this.checked()) return;
            // Marcar o primeiro como checado
            this.radios[0].checked = true;
        },
        checked() {
            if (!this.radios.length) return null;
            return Array.from(this.radios).find(r => r.checked);
        },

        filter(onlineMethods, localMethods) {
            const onlineGroup = document.querySelector('[data-payment-group="online"]');
            const localGroup = document.querySelector('[data-payment-group="local"]');

            const processGroup = (group, allowedList) => {
                if (!group) return;
                const radios = group.querySelectorAll(`[${config.selectors.payment.method}]`);

                radios.forEach(radio => {
                    const methodKey = radio.getAttribute(config.selectors.payment.method);
                    const methodValue = radio.value;

                    // Verifica se a chave do método ou o valor estão na lista permitida
                    const isAvailable = allowedList.includes(methodKey) || allowedList.includes(methodValue);

                    if (isAvailable) {
                        radio.disabled = false;
                    } else {
                        radio.disabled = true;
                        if (radio.checked) radio.checked = false;
                    }
                });

                // Toggle do grupo (details)
                /* const hasActive = group.querySelectorAll(`[${config.selectors.payment.method}]:not(:disabled)`).length > 0;
                hasActive ? showSmooth(group) : hideSmooth(group); */
            };

            processGroup(onlineGroup, onlineMethods);
            processGroup(localGroup, localMethods);

            this.checkFirst();

        },
        checkFirst() {
            // UX: Se nada estiver marcado após o filtro, marca o primeiro habilitado do formulário todo
            const allRadios = document.querySelectorAll(`[${config.selectors.payment.method}]`);
            const anyChecked = Array.from(allRadios).some(r => r.checked && !r.disabled);

            if (!anyChecked) {
                const firstValid = Array.from(allRadios).find(r => !r.disabled);
                if (firstValid) {
                    firstValid.checked = true;
                    firstValid.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
        }
    };

    const logistic = {
        radios: document.querySelectorAll(config.selectors.logistic.typeInput),
        pickupBox: document.querySelector(config.selectors.containers.logisticPickup),
        deliveryBox: document.querySelector(config.selectors.containers.logisticDelivery),
        checked() {
            if (!this.radios.length) return null;
            return Array.from(this.radios).find(r => r.checked);
        },
        checkedPickupAddress() {
            if (!this.pickupBox) return null;
            return this.pickupBox.querySelector(config.selectors.logistic.pickupAddress + ':checked');
        },
        checkedDeliveryAddress() {
            if (!this.deliveryBox) return null;
            return this.deliveryBox.querySelector(config.selectors.logistic.deliveryAddress + ':checked');
        },
        init(changeSummary = true) {
            if (!this.radios.length) return;
            // Pega o defaultType do container pai (definido no Twig)
            const container = document.querySelector(config.selectors.containers.logistic);
            const defaultType = container ? container.dataset.defaultType : null;

            this.radios.forEach(input => {
                input.addEventListener('change', (e) => {
                    const radio = e.target;
                    const type = radio.value;

                    if (changeSummary) {
                        const feeCents = parseInt(radio.dataset.cost || 0);
                        summary.shippingValue.dataset.raw = feeCents;
                        summary.shippingValue.textContent = formatCurrency(feeCents);
                        summary.shippingName.textContent = type === 'pickup' ? 'Taxa de Retirada' : 'Taxa de Entrega';
                        summary.updateTotal();
                    }

                    if (changeSummary) {
                        if (schedule.title) {
                            schedule.title.textContent = type === 'pickup' ? 'Quando deseja retirar?' : 'Quando deseja receber?';
                        }

                        if (schedule.deliveryDesc && schedule.pickupDesc) {
                            if (type === 'pickup') {
                                hideSmooth(schedule.deliveryDesc);
                                showSmooth(schedule.pickupDesc);
                            } else {
                                hideSmooth(schedule.pickupDesc);
                                showSmooth(schedule.deliveryDesc);
                            }
                        }
                    }

                    if (type === 'pickup') {
                        showSmooth(this.pickupBox);
                        hideSmooth(this.deliveryBox);

                        // Selecionar o primeiro endereço
                        if (!logistic.checkedPickupAddress()) {
                            const addresses = this.pickupBox.querySelectorAll(config.selectors.logistic.pickupAddress);
                            if (addresses.length) addresses[0].checked = true;
                        }
                    } else {
                        showSmooth(this.deliveryBox);
                        hideSmooth(this.pickupBox);

                        // Selecionar o primeiro endereço
                        if (!logistic.checkedDeliveryAddress()) {
                            const addresses = this.deliveryBox.querySelectorAll(config.selectors.logistic.deliveryAddress);
                            if (addresses.length) addresses[0].checked = true;
                        }
                    }
                    if (changeSummary) {
                        schedule.renderHours();
                    }

                    // Dentro do listener de change do logistic
                    /* const currentSchedule = schedule.checkedDay() || schedule.checked();
                    if (currentSchedule) schedule.updatePaymentAvailability(currentSchedule); */
                });
            });

            // SELEÇÃO AUTOMÁTICA
            let targetInput = [...this.radios].find(r => r.checked)
                || [...this.radios].find(i => i.value === defaultType)
                || this.radios[0];
            if (targetInput) {
                targetInput.checked = true;
                targetInput.dispatchEvent(new Event('change'));
            }
        },
    };

    const checkout = {

        // Método para desabilitar/habilitar as interações
        setProcessing(form, isProcessing) {
            // Bloqueia o formulário todo (impede cliques e mudanças de input)
            const mainContainers = [
                config.selectors.containers.logistic,
                config.selectors.containers.schedule,
                config.selectors.containers.payment,
                config.selectors.containers.summary,
                config.selectors.containers.notes,
            ];

            mainContainers.forEach(selector => {
                const el = document.querySelector(selector);
                if (el) {
                    el.classList.toggle('pointer-events-none', isProcessing);
                    el.classList.toggle('opacity-60', isProcessing);
                }
            });
        },
        init() {
            const form = document.querySelector(config.selectors.checkoutForm);
            if (!form) return;

            logistic.init();
            schedule.init();
            paymentMethods.init();

            form.addEventListener('submit', (e) => {
                let errors = [];

                if (!logistic.checked()) {
                    errors.push("Selecione Entrega ou Retirada.");
                } else {
                    if (logistic.checked().value === 'delivery') {
                        if (!logistic.checkedDeliveryAddress()) {
                            errors.push("Selecione um endereço.");
                        }
                    } else {
                        if (!logistic.checkedPickupAddress()) {
                            errors.push("Selecione um local de retirada.");
                        }
                    }
                }

                if (!schedule.checked()) {
                    errors.push("Selecione Agendamento ou Imediato.");
                } else {
                    if (schedule.checked().value === 'scheduled') {
                        if (!schedule.checkedDay()) {
                            errors.push("Selecione um dia.");
                        }
                        if (!schedule.checkedHour()) {
                            errors.push("Selecione um horário.");
                        }
                    }
                }

                if (!paymentMethods.checked()) {
                    errors.push("Selecione o meio de pagamento.");
                }


                if (errors.length > 0) {
                    e.preventDefault();
                    Toast.show(errors[0], 'error');

                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn && submitBtn.dataset.originalText) {
                        submitBtn.innerHTML = submitBtn.dataset.originalText;
                        submitBtn.classList.remove("pointer-events-none", "opacity-70");
                    }

                } else {
                    // SUCESSO: Bloqueia tudo antes de enviar
                    this.setProcessing(form, true);
                }
            });
        },
    };

    const orderChangue = {
        init() {

            const scheduleForm = document.querySelector(config.selectors.scheduleForm);
            if (scheduleForm) {
                schedule.init();

                scheduleForm.addEventListener('submit', (e) => {
                    let errors = [];
                    if (!schedule.checked()) {
                        errors.push("Selecione Agendamento ou Imediato.");
                    } else {
                        if (schedule.checked().value === 'scheduled') {
                            if (!schedule.checkedDay()) {
                                errors.push("Selecione um dia.");
                            }
                            if (!schedule.checkedHour()) {
                                errors.push("Selecione um horário.");
                            }
                        }
                    }

                    if (errors.length > 0) {
                        e.preventDefault();
                        Toast.show(errors[0], 'error');

                        const submitBtn = scheduleForm.querySelector('button[type="submit"]');
                        if (submitBtn && submitBtn.dataset.originalText) {
                            submitBtn.innerHTML = submitBtn.dataset.originalText;
                            submitBtn.classList.remove("pointer-events-none", "opacity-70");
                        }
                    } else {
                        // Desabilitar todo o form
                        scheduleForm.classList.add('pointer-events-none', 'opacity-70');
                    }
                });
            }

            const logisticsForm = document.querySelector(config.selectors.logisticsForm);
            if (logisticsForm) {
                logistic.init(false);

                logisticsForm.addEventListener('submit', (e) => {
                    let errors = [];

                    if (!logistic.checked()) {
                        errors.push("Selecione Entrega ou Retirada.");
                    } else {
                        if (logistic.checked().value === 'delivery') {
                            if (!logistic.checkedDeliveryAddress()) {
                                errors.push("Selecione um endereço.");
                            }
                        } else {
                            if (!logistic.checkedPickupAddress()) {
                                errors.push("Selecione um local de retirada.");
                            }
                        }
                    }

                    if (errors.length > 0) {
                        e.preventDefault();
                        Toast.show(errors[0], 'error');

                        const submitBtn = logisticsForm.querySelector('button[type="submit"]');
                        if (submitBtn && submitBtn.dataset.originalText) {
                            submitBtn.innerHTML = submitBtn.dataset.originalText;
                            submitBtn.classList.remove("pointer-events-none", "opacity-70");
                        }
                    } else {
                        // Desabilitar todo o form
                        logisticsForm.classList.add('pointer-events-none', 'opacity-70');
                    }
                });
            }


            //  --- METODOS DE PAGAMENTO ---
            const paymentMethodsForm = document.querySelector(config.selectors.paymentMethodsForm);
            if (paymentMethodsForm) {
                paymentMethods.init();
                paymentMethodsForm.addEventListener('submit', (e) => {
                    if (!paymentMethods.checked()) {
                        e.preventDefault();
                        Toast.show("Selecione um meio de pagamento.", 'error');

                        const submitBtn = paymentMethodsForm.querySelector('button[type="submit"]');
                        if (submitBtn && submitBtn.dataset.originalText) {
                            submitBtn.innerHTML = submitBtn.dataset.originalText;
                            submitBtn.classList.remove("pointer-events-none", "opacity-70");
                        }
                    } else {
                        // Desabiltar todo o form
                        paymentMethodsForm.classList.add('pointer-events-none', 'opacity-70');
                    }
                });
            }
        }
    };

    return {
        init: () => {
            checkout.init();
            orderChangue.init();
        }
    };

})();

export default OrderFlow;