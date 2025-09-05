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
import { ChatManager } from './js/chat_manager.js';

// Chama a função no carregamento inicial da página.
//document.addEventListener('DOMContentLoaded', theme);
// Isso garante que o listener seja reanexado ao novo DOM.
document.addEventListener('turbo:load', theme);

function theme() {

    /** Serviço de Notificação Push **/
    const vapidPublicKey = document.body.dataset.vapidPublicKey;
    if (vapidPublicKey) {
        new PushManager(vapidPublicKey);
    }

    /**
     * Tenta inicializar o ChatManager.
     * A função lida com a lógica de checagem do SimpleBar.
     */
    const chatContainer = document.getElementById('chat-scroll-container');
    if (chatContainer) {
        initializeChat(chatContainer);
    }
    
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
        if (toasts.length === 0) {
            return;
        }
        toasts.forEach(toast => {
            const closeButton = toast.querySelector('.close-toast');
            
            // Adiciona um timer para remover o toast após 5 segundos
            setTimeout(() => {
                toast.remove();
            }, 5000);

            // Adiciona um listener de clique ao botão de fechar
            if (closeButton) {
                closeButton.addEventListener('click', () => {
                    toast.remove();
                });
            }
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

    (function() {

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
            if (fileInput.files.length > 0) {
                submitBtn.disabled = false;
            } else {
                submitBtn.disabled = true;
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
    })();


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

    (function() {
        // Função para inicializar o Cleave em um campo de telefone
        const initializePhoneInput = (element) => {
            if (element) {
                new Cleave(element, {
                    numericOnly: true,
                    delimiters: [' ', ' ', '-', ' '],
                    blocks: [2, 2, 5, 4]
                });
            }
        };

        // Inicializa o Cleave para os elementos que já existem na página
        document.querySelectorAll('.js-phone-input').forEach(initializePhoneInput);

        // Ouve por mudanças no campo de telefone, caso ele seja adicionado dinamicamente
        const phoneInput = document.querySelector('.js-phone-input');
        if (phoneInput) {
        phoneInput.addEventListener('input', () => {
            initializePhoneInput(phoneInput);
        });
        }
    })();
    
    /**
     * @file Copy to Clipboard
     * @description Este script permite copiar texto para a área de transferência quando um elemento específico é clicado. 
     * Os elementos devem ter o atributo `data-copy` com o texto a ser copiado.
     *
     * Quando o usuário clica em um elemento com o atributo `data-copy`, o texto especificado é copiado para a área de transferência,
     * e a classe do elemento é temporariamente alterada para indicar que a cópia foi bem-sucedida.
     *
     * @example
     * HTML:
     * <button data-copy="Texto a ser copiado">Copiar</button>
     *
     * @version 1.0.0
     * @date 2024-06-16
     */

    var dataCopy = (function() {
        // Função para copiar texto para a área de transferência
        function copy(text) {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            document.body.appendChild(textarea);
            textarea.select();
            document.execCommand('copy');
            document.body.removeChild(textarea);
        }

        // Função para lidar com o clique no elemento de cópia
        function handleCopyClick(event) {
            const copyText = event.target.getAttribute('data-copy');
            if (copyText) {
                copy(copyText);
                const originalClass = event.target.className;
                event.target.className = 'fi fi-tr-check-circle fs-6';
                setTimeout(() => {
                    event.target.className = originalClass;
                }, 2000);
            }
        }

        // Adicionar evento de clique a todos os elementos com data-copy
        const copyElements = document.querySelectorAll('[data-copy]');
        copyElements.forEach(element => {
            element.addEventListener('click', handleCopyClick);
        });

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
     * Gerencia o comportamento de botões de envio em formulários.
     *
     * Esta função adiciona eventos de clique a botões de envio em formulários para:
     * - Verificar se o formulário é válido antes de prosseguir.
     * - Identificar inputs do tipo "file" e contabilizar os arquivos anexados por tipo.
     * - Exibir uma mensagem de aviso caso o envio inclua muitos arquivos, indicando que pode demorar.
     * - Atualizar o botão de envio com um indicador de carregamento e desativá-lo temporariamente.
     *
     * Requisitos:
     * - Cada botão deve estar dentro de um formulário válido.
     * - Inputs do tipo "file" devem ser utilizados para que a mensagem de aviso seja exibida.
     * - O botão de envio deve possuir o atributo "data-loading" com o valor "true".
     *
     * Classes CSS necessárias:
     * - "alert-danger", "fw-500", "disabled-pointer-events" e outras para estilo do aviso e botão.
     *
     * @returns {void}
     */
    var submits = (function() {
        var submitButtons = document.querySelectorAll("form button[type=submit]");
        if (submitButtons.length) {
            
            // Adiciona evento de clique a cada botão de submit
            submitButtons.forEach(function(button) {
                button.addEventListener("click", function(e) {
                    if(button.dataset.loading === "false") {
                        return;
                    }
                    var form = button.closest("form");
                    
                    if (!form.checkValidity()) return;
                    
                    // Verifica se há algum input do tipo file que não esteja vazio
                    var fileInfo = {};
                    var hasFiles = false;
                    
                    form.querySelectorAll("input[type=file]").forEach(function(fileInput) {
                        if (fileInput.files.length > 0) {
                            hasFiles = true;
                            for (var i = 0; i < fileInput.files.length; i++) {
                                var fileType = fileInput.files[i].type.split('/')[0]; // Obtém o tipo do arquivo (imagem, vídeo, etc.)
                                fileInfo[fileType] = (fileInfo[fileType] || 0) + 1; // Conta a quantidade de arquivos por tipo
                            }
                        }
                    });
                    
                    button.innerHTML = `
                        <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Aguarde...
                    `;
                    button.classList.add("disabled-pointer-events");
                    return true;
                });
            });
        }
    })();

    /**
     * Validação de Inputs com Regex e Exibição de Tooltips
     *
     * Este script aplica validação personalizada a campos de formulário que possuem o atributo `data-pattern`.
     * A validação é feita utilizando uma expressão regular definida no atributo `data-pattern` e exibe 
     * feedback ao usuário durante a digitação.
     */
    (function () {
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

    })();
}

/**
 * Função responsável por inicializar o chat de forma segura.
 * @param {HTMLElement} containerElement
 */
function initializeChat(containerElement) {
    // Verifica se o SimpleBar já inicializou e a classe 'simplebar-content' está presente
    const simplebarContentExists = containerElement.querySelector('.simplebar-content');

    if (simplebarContentExists) {
        // Se a classe já existir, inicializa imediatamente
        new ChatManager(containerElement);
    } else {
        // Se a classe não existir, espera pelo evento de inicialização
        const initListener = () => {
            new ChatManager(containerElement);
            // Remove o listener para evitar que ele seja chamado mais de uma vez
            containerElement.removeEventListener('simplebar.init', initListener);
        };
        containerElement.addEventListener('simplebar.init', initListener);
    }
}
