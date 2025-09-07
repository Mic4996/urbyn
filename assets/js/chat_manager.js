/**
 * Gerenciador de Chat - chat_manager.js
 * Lida com a conexão WebSocket, polling de fallback, envio de formulário via AJAX
 * e atualizações da interface do utilizador (UI).
 */
export class ChatManager {
    /**
     * @param {HTMLElement} containerElement O elemento principal do chat que contém os atributos data-*.
     */
    constructor(containerElement) {
        if (!containerElement) {
            console.error("ChatManager: O elemento do container não foi fornecido.");
            return;
        }

        this.container = containerElement;
        this.config = containerElement.dataset; // Acede a todos os atributos data-*

        // Elementos da UI
        this.form = document.querySelector('form[name="support_message"]');
        this.messageTextarea = this.form?.querySelector('textarea');
        this.submitButton = this.form?.querySelector('button[type="submit"]');
        this.messageListContainer = this.container.querySelector('.simplebar-content');
        this.emptyContent = this.container.querySelector('.empty-content');
        this.chatInfo = document.querySelector('.chat-info');

        // Estado da aplicação
        this.webSocket = null;
        this.pollingIntervalId = null;
        this.heartbeatIntervalId = null; // ID do novo temporizador do WebSocket
        this.lastSyncTimestamp = 0;
        this.pingTimeout = null; // Temporizador para o ping-pong
        // Lê a configuração do atributo data-* para saber se o WebSocket está ativo
        this.isWebSocketEnabled = this.config.websocketEnabled === 'true';
        this.viewMode = this.config.viewMode || 'user'; // O padrão é 'user'
        this.logEvents = true;

        // Lógica de reconexão
        this.reconnectAttempts = 0;
        this.reconnectTimeoutId = null;
        this.maxReconnectAttempts = 3;

       /*  if (this.config.chatActive === 'false'){
            // Rolar ate a ultima messagem msm com o chat desativado caso exista messagens
            this.scrollToBottom();
            return;
        } */

        const openChatButton = document.getElementById('js-open-chat');
        const closeChatButton = document.getElementById('js-close-chat');
        const chatContainer = document.getElementById('js-chat-container');
        if (!closeChatButton || !chatContainer) {
            console.error("ChatManager: Botão de fechar chat ou container não encontrados.");
            return;
        }

        openChatButton?.addEventListener('click', () => {
            chatContainer.classList.remove('hidden');
            this.scrollToBottom();
        });

        closeChatButton.addEventListener('click', () => {
            chatContainer.classList.add('hidden');
        });

        this.init();
    }

    /**
     * Inicializa todos os componentes do chat.
     */
    init() {
        if (!this.form && this.config.chatActive === 'true') {
            console.error("ChatManager: O elemento form não foi encontrado.");
            return;
        }

        if (!this.messageListContainer) {
            console.error("ChatManager: O elemento messageListContainer não foi encontrado.");
            return;
        }

        if(this.config.chatActive === 'true'){
            this.setupFormListener();
        }
        
        this.scrollToBottom();
        this.startHeartbeat(); // Inicia o sinal de vida assim que a página carrega

        // Com base na configuração, decide se conecta via WebSocket ou inicia o polling.
        if (this.isWebSocketEnabled) {
            this.connectWebSocket();
        } else {
            if(this.logEvents){
                console.warn("WebSockets estão desativados pela configuração. A iniciar apenas com o polling de fallback.");
            }
            this.startPolling();
        }
    }

    startHeartbeat() {
        if (this.heartbeatIntervalId) return; // Evita múltiplos intervalos
        if(this.logEvents){
           console.log("A iniciar pulsação de presença a cada 15 segundos.");
        }
        this.sendHeartbeat(); // Envia a primeira pulsação imediatamente
        this.heartbeatIntervalId = setInterval(() => this.sendHeartbeat(), 15000);
    }
    
    async sendHeartbeat() {
        try {
            // Enviamos um pedido POST simples. O importante é a chamada em si.
            await fetch(this.config.heartbeatUrl, { method: 'POST' });
        } catch (error) {
            console.error("Falha ao enviar o sinal de vida:", error);
        }
    }
    
   /*  stopHeartbeat() {
        if (this.heartbeatIntervalId) {
            clearInterval(this.heartbeatIntervalId);
            this.heartbeatIntervalId = null;
        }
    } */

    /**
     * ADICIONAMOS: Nova lógica para o heartbeat do WebSocket.
     * Envia 'ping' para o servidor a cada 30 segundos e espera por um 'pong'.
     */
    startWebSocketHeartbeat() {
        if (this.heartbeatIntervalId) {
            return;
        }
        const pingInterval = 30000; // 30 segundos
        const pongTimeout = 10000; // 10 segundos para receber o pong

        // Inicia o envio de pings em um intervalo fixo
        this.heartbeatIntervalId = setInterval(() => {
            if (this.webSocket && this.webSocket.readyState === WebSocket.OPEN) {
                try {
                    this.webSocket.send(JSON.stringify({ action: 'ping' }));
                    if (this.logEvents) {
                        console.log("Enviando 'ping' para o servidor.");
                    }
                } catch (e) {
                    console.error("Falha ao enviar ping:", e);
                }

                // Inicia um temporizador para fechar a conexão se não houver resposta
                this.pingTimeout = setTimeout(() => {
                    console.warn("Nenhum 'pong' recebido. Fechando a conexão.");
                    this.webSocket.close();
                }, pongTimeout);
            }
        }, pingInterval);
    }
    
    /**
     * ADICIONAMOS: Para o heartbeat do WebSocket.
     */
    stopWebSocketHeartbeat() {
        if (this.heartbeatIntervalId) {
            clearInterval(this.heartbeatIntervalId);
            this.heartbeatIntervalId = null;
        }
        if (this.pingTimeout) {
            clearTimeout(this.pingTimeout);
            this.pingTimeout = null;
        }
    }

    /**
     * Adiciona o listener para o envio do formulário via AJAX com UI Otimista.
     */
    setupFormListener() {
        this.form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const content = this.messageTextarea.value.trim();
            if (content === '') return;

            const date = new Date();
            const hours = date.getHours();
            const minutes = date.getMinutes().toString().padStart(2, '0');
            const suffix = hours >= 12 ? 'pm' : 'am';
            const hour12 = ((hours + 11) % 12 + 1); // converte para formato 12h

            const createdAt = `${hour12}:${minutes} ${suffix}`;

            // 1. Cria um objeto de mensagem temporário para exibição imediata.
            const optimisticMessage = {
                id: `temp_${Date.now()}`,
                content: content,
                author: {
                    identifier: this.config.currentUserIdentifier,
                    name: "Você" // O nome não é crucial aqui
                },
                createdAt: createdAt
            };
            this.addMessageToChat(optimisticMessage, true);

            // Guarda o conteúdo e limpa o campo de texto
            const formData = new FormData(this.form);
            this.messageTextarea.value = '';
            this.messageTextarea.dispatchEvent(new Event("input"));

            // Bloqueia a UI
            this.messageTextarea.disabled = true;
            this.submitButton.disabled = true;

            try {
                // Envia os dados para o endpoint AJAX
                const response = await fetch(this.form.action, {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) {
                    throw new Error(`Erro no servidor: ${response.status}`);
                }
                
                // O backend vai enviar a mensagem via WebSocket para todos.
                // O nosso 'onmessage' vai tratar de substituir a mensagem temporária.
                // No caso de o WebSocket não estar conectado, podemos usar a resposta do AJAX
                // para atualizar a mensagem otimista com o ID real.
                if (!this.webSocket || this.webSocket.readyState !== WebSocket.OPEN) {
                    const savedMessage = await response.json();

                    if(savedMessage.disableForm || savedMessage.isClosed){
                        this.removeMessage(optimisticMessage.id);
                        this.updateChatUI(savedMessage);
                        return;
                    }
                    
                    this.updateOrAddMessage(savedMessage);
                    // Re-habilita a UI
                    this.messageTextarea.disabled = false;
                    this.submitButton.disabled = false;
                    this.messageTextarea.focus();
                }

            } catch (error) {
                console.error("Falha ao enviar mensagem:", error);
                this.removeMessage(optimisticMessage.id);
                this.messageTextarea.value = content;
            } finally {
                // Re-habilita a UI
                this.messageTextarea.disabled = false;
                this.submitButton.disabled = false;
                this.messageTextarea.focus();
            }
        });
    }

    /**
     * Tenta conectar-se ao servidor WebSocket.
     */
    connectWebSocket() {
        const socketUrl = `wss://${this.config.webSocketHost}/ws/support`;
        if(this.logEvents){
            console.log(`A tentar conectar-se ao WebSocket em: ${socketUrl}`);
        }
        this.webSocket = new WebSocket(socketUrl);

/*         this.webSocket.onopen = () => {
            if(this.logEvents){
                console.log("Conexão de rede WebSocket aberta. A enviar pedido de inscrição...");
            }
            this.stopPolling();
            const subscribeMessage = { action: "subscribe", ticket_id: this.config.ticketId };
            this.webSocket.send(JSON.stringify(subscribeMessage));
            // NOVO: Inicia o heartbeat do WebSocket
            this.startWebSocketHeartbeat();
        }; */

        this.webSocket.onopen = () => {
            if(this.logEvents){
                console.log("Conexão de rede WebSocket aberta. A enviar pedido de inscrição...");
            }
            this.reconnectAttempts = 0; // Resetar o contador de tentativas
            this.stopPolling();
            this.stopReconnectTimer(); // Para o temporizador de reconexão
            const subscribeMessage = { action: "subscribe", ticket_id: this.config.ticketId };
            this.webSocket.send(JSON.stringify(subscribeMessage));
            this.startWebSocketHeartbeat();
        };

        this.webSocket.onmessage = (event) => {
            const data = JSON.parse(event.data);
            console.log('data-socket', data);

            // NOVO: Reseta o temporizador de ping-pong sempre que uma mensagem é recebida
            if (this.pingTimeout) {
                clearTimeout(this.pingTimeout);
            }

            // Usamos um switch para lidar com as diferentes ações do servidor
            switch (data.action) {
                case 'form_chat':
                    if(this.logEvents){
                        console.log("Pedido para manipulação do form recebido:", data.chat);
                    }

                    this.updateChatUI(data.chat);

                    break;
                case 'new_message':
                    if(this.logEvents){
                        console.log("Nova mensagem de chat recebida:", data.message);
                    }
                    this.updateOrAddMessage(data.message);
                    break;

                case 'edit_message':
                    if(this.logEvents){
                        console.log("Pedido para editar mensagem recebido:", data);
                    }
                    this.editMessageInChat(data.message_id, data.content);
                    break;

                case 'delete_message':
                    if(this.logEvents){
                        console.log("Pedido para apagar mensagem recebido:", data);
                    }
                    this.removeMessage(data.message_id);
                    //this.updateChatUI(data.chat);
                    break;
                    
                case 'system':
                    if(data.status === 'subscribed') {
                        if(this.logEvents){
                            console.log(`%cINSCRIÇÃO CONFIRMADA! Conectado ao canal ${data.channel}`, "color: green; font-weight: bold;");
                        }
                    }
                    break;
                case 'pong':
                    // NOVO: Log de resposta do heartbeat
                    if (this.logEvents) {
                        console.log("Resposta 'pong' recebida.");
                    }
                    break;
                
                default:
                    console.warn("Ação desconhecida recebida via WebSocket:", data);
            }
        };

/*         this.webSocket.onclose = () => {
            if(this.logEvents){
                console.warn('Conexão WebSocket fechada. A ativar polling de fallback.');
            }
            this.webSocket = null;
            // NOVO: Para o heartbeat do WebSocket ao fechar
            this.stopWebSocketHeartbeat();
            this.startPolling();
        }; */

        // Substitua o bloco onclose pelo seguinte
        this.webSocket.onclose = () => {
            if(this.logEvents){
                console.warn('Conexão WebSocket fechada.');
            }
            
            // Parar o heartbeat e limpar a referência do socket
            this.webSocket = null;
            this.stopWebSocketHeartbeat();
            
            // NOVO: Lógica de reconexão com limite de tentativas
            if (this.reconnectAttempts < this.maxReconnectAttempts) {
                this.reconnectAttempts++;
                const delay = 3000 * this.reconnectAttempts; // 3, 6, 9 segundos de atraso
                
                if(this.logEvents){
                    console.log(`Tentativa de reconexão ${this.reconnectAttempts} de ${this.maxReconnectAttempts}. Reconectando em ${delay / 1000}s...`);
                }
                
                // Ativa o polling imediatamente enquanto espera para tentar reconectar
                this.startPolling();
                
                // Agenda a próxima tentativa de conexão
                this.reconnectTimeoutId = setTimeout(() => {
                    if(this.isWebSocketEnabled){
                        // Tenta reconectar se a funcionalidade ainda estiver ativa
                        this.connectWebSocket();
                    }
                }, delay);
            } else {
                if(this.logEvents){
                    console.error(`Limite de ${this.maxReconnectAttempts} tentativas de reconexão do WebSocket atingido. Mantendo o polling.`);
                }
                this.startPolling();
            }
        };

        this.webSocket.onerror = (error) => {
            console.error('Erro no WebSocket.', error);
        };
    }

    /**
     * Para o temporizador de reconexão.
     */
    stopReconnectTimer() {
        if (this.reconnectTimeoutId) {
            clearTimeout(this.reconnectTimeoutId);
            this.reconnectTimeoutId = null;
        }
    }

    startPolling() {
        if (this.pollingIntervalId) return;
        if(this.logEvents){
           console.log("A iniciar polling de sincronização a cada 15 segundos.");
        }
        this.syncChatState();
        this.pollingIntervalId = setInterval(() => this.syncChatState(), 15000);
    }

    /**
     * Para o polling.
     */
    stopPolling() {
        if (this.pollingIntervalId) {
            clearInterval(this.pollingIntervalId);
            this.pollingIntervalId = null;
            if(this.logEvents){
                console.log("Polling de fallback interrompido.");
            }
        }
    }

    async syncChatState() {
        try {
            // Monta a URL para o novo endpoint de sincronização
            const syncUrl = `${this.config.syncUrl}?since=${this.lastSyncTimestamp}`;
            const response = await fetch(syncUrl);
            
            if (!response.ok) return;

            const data = await response.json();
            console.log('data: ', data);
            // 1. Processa todas as ações (eventos) recebidas do servidor
            if (data.actions && data.actions.length > 0) {
                if(this.logEvents){
                    console.log(`Polling: ${data.actions.length} novas ações recebidas.`);
                }
                data.actions.forEach(action => {
                    // A mesma lógica do switch do WebSocket!
                    switch (action.action) {
                        case 'new_message':
                            this.updateOrAddMessage(action.message);
                            break;
                        case 'edit_message':
                            this.editMessageInChat(action.message_id, action.content);
                            break;
                        case 'delete_message':
                            this.removeMessage(action.message_id);
                            break;
                    }
                });
            }

            // 2. Atualiza a UI com o estado mais recente do chat
            if (data.chatState) {
                this.updateChatUI(data.chatState);
            }

            // 3. Guarda o timestamp mais recente para a próxima chamada
            this.lastSyncTimestamp = data.latestTimestamp;
            console.log(`lastSyncTimestamp: ${data.latestTimestamp}`);

        } catch (error) {
            console.error("Erro durante a sincronização do polling:", error);
        }
    }


    // Crie este novo método para atualizar a UI
    updateChatUI(chatState) {
        // Esta lógica vem do seu onmessage do WebSocket
        if (chatState.isClosed) {
            this.submitButton.disabled = true;
            this.chatInfo.style.display = "block";
            this.chatInfo.innerText = chatState.userMessage;
            this.removeOptimisticMessage();
        } else {
            if (chatState.disableForm) {
                this.chatInfo.style.display = "block";
                this.chatInfo.innerText = chatState.userMessage;
                this.submitButton.disabled = true;
                this.removeOptimisticMessage();
            } else {
                this.chatInfo.style.display = "none";
                this.submitButton.disabled = false;
            }
        }
    }


    // --- FUNÇÕES DE MANIPULAÇÃO DA UI ---

    addMessageToChat(message, isOptimistic = false) {
        if (document.querySelector(`.message-item[data-message-id="${message.id}"]`)) return;
        if(this.emptyContent){
            this.emptyContent.style.display = "none";
        }
        // Ocultar o chat info se houver visivel
        if (this.chatInfo && this.chatInfo.style.display !== "none") {
            this.chatInfo.style.display = "none";
        }
        const messageHtml = this.createMessageHTML(message, isOptimistic);
        this.messageListContainer.insertAdjacentHTML('beforeend', messageHtml);
        this.scrollToBottom();
    }
    
/*     updateOrAddMessage(message) {
        // Tenta encontrar uma mensagem otimista (com ID temporário) para atualizar
        const optimisticMessageEl = document.querySelector('.message-item[data-message-id^="temp_"]');
        
        // Verifica também se o conteúdo é o mesmo, para ter mais certeza
        if (optimisticMessageEl && optimisticMessageEl.querySelector('.message-content').innerText === message.content) {
            if(this.logEvents){
                console.log("Mensagem otimista encontrada. A atualizar com o ID real:", message.id);
            }
            optimisticMessageEl.dataset.messageId = message.id;
            optimisticMessageEl.classList.remove('optimistic');
        } else {
            // Se não, é uma mensagem nova de outra pessoa
            this.addMessageToChat(message);
        }
    } */
    updateOrAddMessage(message) {
        const optimisticMessageEl = document.querySelector('.message-item[data-message-id^="temp_"]');

        if (optimisticMessageEl) {
            if (this.logEvents) {
                console.log("Mensagem otimista encontrada. Atualizando para ID real:", message.id);
            }
            optimisticMessageEl.dataset.messageId = message.id;
            // Adicionar o novo conteudo da messagem
            optimisticMessageEl.querySelector('.message-content').innerHTML = message.content;
            optimisticMessageEl.classList.remove('optimistic');
            return;
           /*  // Texto da otimista
            const optimisticText = optimisticMessageEl.querySelector('.message-content').innerText.trim();
            // Texto da real (ignorando HTML extra, apenas texto visível)
            const realText = (message.content || "").replace(/<[^>]+>/g, "").trim();

            if (optimisticText === realText) {
                if (this.logEvents) {
                    console.log("Mensagem otimista encontrada. Atualizando para ID real:", message.id);
                }
                optimisticMessageEl.dataset.messageId = message.id;
                optimisticMessageEl.classList.remove('optimistic');
                return;
            } */
        }

        // Se não encontrou correspondência → adiciona como nova
        this.addMessageToChat(message);
    }


    editMessageInChat(messageId, newContent) {
        const messageToEdit = document.querySelector(`.message-item[data-message-id="${messageId}"]`);
        if (messageToEdit) {
            const contentDiv = messageToEdit.querySelector('.message-content');
            if (contentDiv) {
                const sanitizedContent = newContent.replace(/\n/g, '<br>');
                contentDiv.innerHTML = sanitizedContent + ' <small class="ms-1 text-muted-light">(editada)</small>';
            }
        }
    }

/*     removeOptimisticMessage() {
        const optimisticMessageEl = document.querySelector('.message-item[data-message-id^="temp_"]');
        if (optimisticMessageEl){
            const id = optimisticMessageEl.dataset.messageId;
            if(this.logEvents){
                console.log("Mensagem otimista encontrada. Para remoção:", id);
            }
            this.removeMessage(id);
        }
    } */
removeOptimisticMessage() {
    const optimisticMessageEl = document.querySelectorAll('.message-item[data-message-id^="temp_"]');
    if (optimisticMessageEl.length > 0) {
        optimisticMessageEl.forEach(messageEl => {
            const id = messageEl.dataset.messageId;
            if (this.logEvents) {
                console.log("Mensagem otimista encontrada. Para remoção:", id);
            }
            this.removeMessage(id);
        });
    }
}

    removeMessage(messageId) {
        const messageToDelete = document.querySelector(`.message-item[data-message-id="${messageId}"]`);
        if (messageToDelete) {
            messageToDelete.style.transition = 'opacity 0.5s ease';
            messageToDelete.style.opacity = '0';
            setTimeout(() => messageToDelete.remove(), 500);
        }
    }
createMessageHTML(message, isOptimistic = false) {
    const isCurrentUser = message.author.identifier === this.config.currentUserIdentifier;

    const sanitizedContent = message.content;

    // Avatar + Nome
    let authorAvatarHTML = "";
    let authorName = "";

    if (isCurrentUser) {
        authorName = "Você";
        authorAvatarHTML = `
            <div class="flex-shrink-0 ms-2">
                <img class="w-7 h-7 rounded-full" src="${this.config.userPicturePath}" alt="Avatar">
            </div>`;
    } else {
        authorName = this.config.otherUserName || "Suporte";
        if (this.viewMode === "user") {
            // Outro é o suporte → SVG
            authorAvatarHTML = `
                <div class="flex-shrink-0 me-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-gray-500 dark:text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                        <path d="m8.5,9.5c0,.551.128,1.073.356,1.537-.49.628-.795,1.407-.836,2.256-.941-.988-1.52-2.324-1.52-3.792,0-3.411,3.122-6.107,6.659-5.381,2.082.428,3.769,2.105,4.213,4.184.134.628.159,1.243.091,1.831-.058.498-.495.866-.997.866h-.045c-.592,0-1.008-.527-.943-1.115.044-.395.021-.81-.08-1.233-.298-1.253-1.32-2.268-2.575-2.557-2.286-.525-4.324,1.207-4.324,3.405Zm-3.89-1.295c.274-1.593,1.053-3.045,2.261-4.178,1.529-1.433,3.531-2.141,5.63-2.011,3.953.256,7.044,3.719,6.998,7.865-.019,1.736-1.473,3.118-3.208,3.118h-2.406c-.244-.829-1.002-1.439-1.91-1.439-1.105,0-2,.895-2,2s.895,2,2,2c.538,0,1.025-.215,1.384-.561h2.932c2.819,0,5.168-2.245,5.208-5.063C21.573,4.715,17.651.345,12.63.021c-2.664-.173-5.191.732-7.126,2.548-1.499,1.405-2.496,3.265-2.855,5.266-.109.608.372,1.166.989,1.166.472,0,.893-.329.972-.795Zm7.39,8.795c-3.695,0-6.892,2.292-7.955,5.702-.165.527.13,1.088.657,1.253.526.159,1.087-.131,1.252-.657.789-2.53,3.274-4.298,6.045-4.298s5.257,1.768,6.045,4.298c.134.428.528.702.955.702.099,0,.198-.015.298-.045.527-.165.821-.726.657-1.253-1.063-3.41-4.26-5.702-7.955-5.702Z"/>
                    </svg>
                </div>`;
        } else {
            // Outro é o utilizador
            authorAvatarHTML = `
                <div class="flex-shrink-0 me-2">
                    <img class="w-7 h-7 rounded-full" src="${this.config.otherUserPicturePath}" alt="Avatar do Utilizador">
                </div>`;
        }
    }

    // Bolha da mensagem
    const messageBoxClasses = isCurrentUser
        ? "max-w-[85%] bg-indigo-600 text-white ml-auto rounded-2xl rounded-br-none message-bubble-right"
        : "max-w-[85%] bg-gray-100 dark:bg-slate-700 text-slate-800 dark:text-slate-200 mr-auto rounded-2xl rounded-bl-none message-bubble-left";

    //const optimisticClass = isOptimistic ? "opacity-70" : "";
    //${optimisticClass}

    return `
        <div class="mb-3 max-w-xl message-item ${isCurrentUser ? "ml-auto" : ""} " data-message-id="${message.id}">
            <div class="flex items-end mb-2 ${isCurrentUser ? "justify-end" : "justify-start"}">
                ${!isCurrentUser ? authorAvatarHTML : ''}
                <div class="relative px-3 py-2 text-sm ${messageBoxClasses}">
                    <span class="message-content">${sanitizedContent}</span>
                </div>
                ${isCurrentUser ? authorAvatarHTML : ''}
            </div>
            <div class="text-xs text-slate-500 dark:text-slate-400 ${isCurrentUser ? "text-right" : "text-left"}">${message.createdAt}</div>
        </div>`;
}

    
    scrollToBottom() {
        const scrollableEl = this.container.querySelector('.simplebar-content-wrapper');
        if (scrollableEl) {
            scrollableEl.scrollTop = scrollableEl.scrollHeight;
        }
    }
}
