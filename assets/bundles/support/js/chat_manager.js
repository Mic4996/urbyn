/**
 * Gerenciador de Chat - chat_manager.js
 * Lida com a conexão WebSocket, polling de fallback, envio de formulário via AJAX
 * e atualizações da interface do utilizador (UI).
 */
class ChatManager {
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
        this.heartbeatIntervalId = null;
        this.lastSyncTimestamp = 0;
        // Lê a configuração do atributo data-* para saber se o WebSocket está ativo
        this.isWebSocketEnabled = this.config.websocketEnabled === 'true';
        this.viewMode = this.config.viewMode || 'user'; // O padrão é 'user'
        this.logEvents = false;

        this.init();
    }

    /**
     * Inicializa todos os componentes do chat.
     */
    init() {
        if (!this.form || !this.messageListContainer) {
            console.error("ChatManager: Elementos essenciais do formulário ou da lista de mensagens não foram encontrados.");
            return;
        }
        this.setupFormListener();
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
    
    stopHeartbeat() {
        if (this.heartbeatIntervalId) {
            clearInterval(this.heartbeatIntervalId);
            this.heartbeatIntervalId = null;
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

        this.webSocket.onopen = () => {
            if(this.logEvents){
                console.log("Conexão de rede WebSocket aberta. A enviar pedido de inscrição...");
            }
            this.stopPolling();
            const subscribeMessage = { action: "subscribe", ticket_id: this.config.ticketId };
            this.webSocket.send(JSON.stringify(subscribeMessage));
        };

        // --- AQUI ESTÁ A LÓGICA CORRIGIDA E MELHORADA ---
        this.webSocket.onmessage = (event) => {
            const data = JSON.parse(event.data);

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
                    break;
                    
                case 'system':
                    if(data.status === 'subscribed') {
                        if(this.logEvents){
                            console.log(`%cINSCRIÇÃO CONFIRMADA! Conectado ao canal ${data.channel}`, "color: green; font-weight: bold;");
                        }
                    }
                    break;
                
                default:
                    console.warn("Ação desconhecida recebida via WebSocket:", data);
            }
        };

        this.webSocket.onclose = () => {
            if(this.logEvents){
                console.warn('Conexão WebSocket fechada. A ativar polling de fallback.');
            }
            this.webSocket = null;
            this.startPolling();
        };

        this.webSocket.onerror = (error) => {
            console.error('Erro no WebSocket.', error);
        };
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
            this.form?.remove();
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
        const messageHtml = this.createMessageHTML(message, isOptimistic);
        this.messageListContainer.insertAdjacentHTML('beforeend', messageHtml);
        this.scrollToBottom();
    }
    
    updateOrAddMessage(message) {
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

    removeOptimisticMessage() {
        const optimisticMessageEl = document.querySelector('.message-item[data-message-id^="temp_"]');
        if (optimisticMessageEl){
            const id = optimisticMessageEl.dataset.messageId;
            if(this.logEvents){
                console.log("Mensagem otimista encontrada. Para remoção:", id);
            }
            this.removeMessage(id);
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

    /**
     * Gera o HTML para um balão de mensagem.
     * @param {object} message O objeto da mensagem.
     * @param {boolean} isOptimistic Se a mensagem deve ter um estilo de "a enviar".
     * @returns {string} O HTML da mensagem.
     */
/*     createMessageHTML(message, isOptimistic = false) {
        const isCurrentUser = message.author.identifier === this.config.currentUserIdentifier;
        const sanitizedContent = (message.content || "").replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/\n/g, '<br>');
        
        const supportAvatarHTML = `<div class="flex-shrink-0 pe-2 me-1"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="m8.5,9.5c0,.551.128,1.073.356,1.537-.49.628-.795,1.407-.836,2.256-.941-.988-1.52-2.324-1.52-3.792,0-3.411,3.122-6.107,6.659-5.381,2.082.428,3.769,2.105,4.213,4.184.134.628.159,1.243.091,1.831-.058.498-.495.866-.997.866h-.045c-.592,0-1.008-.527-.943-1.115.044-.395.021-.81-.08-1.233-.298-1.253-1.32-2.268-2.575-2.557-2.286-.525-4.324,1.207-4.324,3.405Zm-3.89-1.295c.274-1.593,1.053-3.045,2.261-4.178,1.529-1.433,3.531-2.141,5.63-2.011,3.953.256,7.044,3.719,6.998,7.865-.019,1.736-1.473,3.118-3.208,3.118h-2.406c-.244-.829-1.002-1.439-1.91-1.439-1.105,0-2,.895-2,2s.895,2,2,2c.538,0,1.025-.215,1.384-.561h2.932c2.819,0,5.168-2.245,5.208-5.063C21.573,4.715,17.651.345,12.63.021c-2.664-.173-5.191.732-7.126,2.548-1.499,1.405-2.496,3.265-2.855,5.266-.109.608.372,1.166.989,1.166.472,0,.893-.329.972-.795Zm7.39,8.795c-3.695,0-6.892,2.292-7.955,5.702-.165.527.13,1.088.657,1.253.526.159,1.087-.131,1.252-.657.789-2.53,3.274-4.298,6.045-4.298s5.257,1.768,6.045,4.298c.134.428.528.702.955.702.099,0,.198-.015.298-.045.527-.165.821-.726.657-1.253-1.063-3.41-4.26-5.702-7.955-5.702Z"/></svg></div>`;
        const userAvatarHTML = `<div class="flex-shrink-0 ps-2 ms-1"><img class="rounded-circle" src="${this.config.userPicturePath}" width="28" alt="Avatar"></div>`;
        const messageBoxClasses = isCurrentUser ? 'bg-primary fs-sm message-box-end py-2 rounded-start-1 text-white ms-auto' : 'me-auto text-dark fs-sm rounded-end-1 py-2 message-box-start';
        const optimisticClass = isOptimistic ? 'optimistic' : '';

        return `<div class="message-item mb-3 ${isCurrentUser ? 'ms-auto' : ''} ${optimisticClass}" style="max-width: 392px;" data-message-id="${message.id}"><div class="d-flex align-items-end mb-2">${!isCurrentUser ? supportAvatarHTML : ''}<div class="card-shadow w-auto ${messageBoxClasses}"><span class="message-content">${sanitizedContent}</span></div>${isCurrentUser ? userAvatarHTML : ''}</div><div class="fs-xs text-body-secondary ${isCurrentUser ? 'text-end' : ''}">${message.createdAt}</div></div>`;
    } */
    /**
     * Gera o HTML para um balão de mensagem, agora consciente do contexto.
     */
/*     createMessageHTML(message, isOptimistic = false) {
        // A lógica para saber se a mensagem é do utilizador que está a ver a página continua a mesma.
        const isCurrentUser = message.author.identifier === this.config.currentUserIdentifier;

        const sanitizedContent = (message.content || "").replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;').replace(/\n/g, '<br>');

        let authorAvatarHTML = '';
        let authorName = '';

        if (isCurrentUser) {
            // Se a mensagem é minha, uso a minha própria imagem.
            authorName = "Você";
            authorAvatarHTML = `<div class="flex-shrink-0 ps-2 ms-1"><img class="rounded-circle" src="${this.config.userPicturePath}" width="28" alt="Avatar"></div>`;
        } else {
            // Se a mensagem NÃO é minha, ela é do "outro".
            // O nome e o avatar do "outro" são passados através dos atributos data-*.
            authorName = this.config.otherUserName || 'Suporte';
            
            // Se o outro for o suporte, usamos o SVG. Se for um utilizador, usamos a sua imagem.
            if (this.viewMode === 'user') { // Eu sou o utilizador, o outro é o suporte
                authorAvatarHTML = `<div class="flex-shrink-0 pe-2 me-1"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 24 24"><path d="m8.5,9.5c0,.551.128,1.073.356,1.537-.49.628-.795,1.407-.836,2.256-.941-.988-1.52-2.324-1.52-3.792,0-3.411,3.122-6.107,6.659-5.381,2.082.428,3.769,2.105,4.213,4.184.134.628.159,1.243.091,1.831-.058.498-.495.866-.997.866h-.045c-.592,0-1.008-.527-.943-1.115.044-.395.021-.81-.08-1.233-.298-1.253-1.32-2.268-2.575-2.557-2.286-.525-4.324,1.207-4.324,3.405Zm-3.89-1.295c.274-1.593,1.053-3.045,2.261-4.178,1.529-1.433,3.531-2.141,5.63-2.011,3.953.256,7.044,3.719,6.998,7.865-.019,1.736-1.473,3.118-3.208,3.118h-2.406c-.244-.829-1.002-1.439-1.91-1.439-1.105,0-2,.895-2,2s.895,2,2,2c.538,0,1.025-.215,1.384-.561h2.932c2.819,0,5.168-2.245,5.208-5.063C21.573,4.715,17.651.345,12.63.021c-2.664-.173-5.191.732-7.126,2.548-1.499,1.405-2.496,3.265-2.855,5.266-.109.608.372,1.166.989,1.166.472,0,.893-.329.972-.795Zm7.39,8.795c-3.695,0-6.892,2.292-7.955,5.702-.165.527.13,1.088.657,1.253.526.159,1.087-.131,1.252-.657.789-2.53,3.274-4.298,6.045-4.298s5.257,1.768,6.045,4.298c.134.428.528.702.955.702.099,0,.198-.015.298-.045.527-.165.821-.726.657-1.253-1.063-3.41-4.26-5.702-7.955-5.702Z"/></svg></div>`;
            } else { // Eu sou o admin, o outro é o utilizador
                authorAvatarHTML = `<div class="flex-shrink-0 pe-2 me-1"><img class="rounded-circle" src="${this.config.otherUserPicturePath}" width="28" alt="Avatar do Utilizador"></div>`;
            }
        }

        const messageBoxClasses = isCurrentUser 
            ? 'bg-primary fs-sm message-box-end py-2 rounded-start-1 text-white ms-auto' 
            : 'me-auto text-dark fs-sm rounded-end-1 py-2 message-box-start';
        const optimisticClass = isOptimistic ? 'optimistic' : '';

        return `<div class="message-item mb-3 ${isCurrentUser ? 'ms-auto' : ''} ${optimisticClass}" style="max-width: 392px;" data-message-id="${message.id}">
                    <div class="d-flex align-items-end mb-2">
                        ${!isCurrentUser ? authorAvatarHTML : ''}
                        <div class="card-shadow w-auto ${messageBoxClasses}"><span class="message-content">${sanitizedContent}</span></div>
                        ${isCurrentUser ? authorAvatarHTML : ''}
                    </div>
                    <div class="fs-xs text-body-secondary ${isCurrentUser ? 'text-end' : ''}">${message.createdAt}</div>
                </div>`;
    } */
createMessageHTML(message, isOptimistic = false) {
    const isCurrentUser = message.author.identifier === this.config.currentUserIdentifier;

    // Sanitizar conteúdo básico (evita XSS)
    const sanitizedContent = (message.content || "")
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;")
        .replace(/\n/g, "<br>");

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
        ? "bg-indigo-600 text-white ml-auto rounded-2xl rounded-br-none message-bubble-right"
        : "bg-white dark:bg-slate-700 text-slate-800 dark:text-slate-200 mr-auto rounded-2xl rounded-bl-none message-bubble-left";

    //const optimisticClass = isOptimistic ? "opacity-70" : "";
    //${optimisticClass}

    return `
        <div class="mb-3 max-w-xl message-item ${isCurrentUser ? "ml-auto" : ""} " data-message-id="${message.id}">
            <div class="flex items-end mb-2 ${isCurrentUser ? "justify-end" : "justify-start"}">
                ${!isCurrentUser ? authorAvatarHTML : ''}
                <div class="relative p-3 text-sm ${messageBoxClasses}">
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

// Inicia o gerenciador de chat quando o DOM estiver pronto.
document.addEventListener('turbo:load', () => {
    const chatContainer = document.getElementById('chat-scroll-container');
    if (chatContainer) {
        const manager = new ChatManager(chatContainer);
        
        // Adiciona um listener para parar o heartbeat quando o utilizador sai da página
        window.addEventListener('beforeunload', () => {
            // Nota: este evento nem sempre é fiável para enviar um pedido final.
            manager.stopHeartbeat();
        });
    }
});
