# -*- coding: utf-8 -*-
# websocket_server.py (Código Final para Produção)

import asyncio
import json
import logging
from aiohttp import web
from http import HTTPStatus

# --- CONFIGURAÇÃO ---
# A porta será gerenciada pelo Gunicorn.
# --------------------

logging.basicConfig(level=logging.INFO, format='%(asctime)s - %(levelname)s - %(message)s')

# Dicionário para rastrear clientes conectados por canal (ticket_id)
CONNECTED_CLIENTS = {}

class WebSocketServer:
    def __init__(self):
        self.app = web.Application()
        self.setup_routes()
        
    def setup_routes(self):
        """Define as rotas da aplicação (HTTP e WebSocket)."""
        self.app.add_routes([
            web.get('/ws/support', self.websocket_handler),
            web.post('/broadcast', self.handle_broadcast),
            web.get('/health', self.handle_health),
        ])
    
    async def register(self, websocket, ticket_id):
        """Registra um novo cliente e envia uma confirmação de volta."""
        channel = f"ticket_{ticket_id}"
        if channel not in CONNECTED_CLIENTS:
            CONNECTED_CLIENTS[channel] = set()
        CONNECTED_CLIENTS[channel].add(websocket)
        logging.info(f"Cliente inscrito no canal {channel}. Clientes no canal: {len(CONNECTED_CLIENTS[channel])}")
        
        try:
            confirmation_message = {
                'action': 'system',
                'status': 'subscribed',
                'channel': channel
            }
            await websocket.send_str(json.dumps(confirmation_message))
            logging.info(f"Confirmação de inscrição enviada para o cliente no canal {channel}")
        except Exception as e:
            logging.error(f"Falha ao enviar confirmação de inscrição: {e}")
            
    async def unregister(self, websocket):
        """Remove um cliente de todos os canais em que ele estava inscrito."""
        channels_to_remove_from = []
        for channel, clients in CONNECTED_CLIENTS.items():
            if websocket in clients:
                clients.remove(websocket)
                logging.info(f"Cliente removido do canal {channel}. Clientes restantes: {len(clients)}")
                if not clients:
                    channels_to_remove_from.append(channel)
        for channel in channels_to_remove_from:
            del CONNECTED_CLIENTS[channel]
            logging.info(f"Canal vazio {channel} removido.")
    
    async def broadcast_to_ticket(self, ticket_id, data):
        """Envia uma mensagem para todos os clientes de um ticket específico."""
        channel = f"ticket_{ticket_id}"
        if channel in CONNECTED_CLIENTS and CONNECTED_CLIENTS[channel]:
            message_to_send = json.dumps(data)
            clients_to_send = list(CONNECTED_CLIENTS[channel])
            tasks = [client.send_str(message_to_send) for client in clients_to_send]
            await asyncio.gather(*tasks, return_exceptions=True)
            logging.info(f"Broadcast para {len(tasks)} cliente(s) no canal {channel}")
            return True
        return False
    
    async def websocket_handler(self, request):
        """
        Manipula a conexão WebSocket.
        O loop irá continuar a receber mensagens depois da inscrição,
        lidando com outros tipos de ações.
        """
        ws = web.WebSocketResponse()
        await ws.prepare(request)
        logging.info("Conexão WebSocket estabelecida")
        
        try:
            async for msg in ws:
                if msg.type == web.WSMsgType.TEXT:
                    data = json.loads(msg.data)
                    action = data.get("action")
                    if action == "subscribe" and "ticket_id" in data:
                        await self.register(ws, data["ticket_id"])
                    elif action == "ping":
                        ticket_id = data.get("ticket_id")
                        pong_message = {
                            'action': 'pong',
                            'ticket_id': ticket_id
                        }
                        await ws.send_str(json.dumps(pong_message))
                        logging.info(f"Heartbeat 'pong' enviado para ticket {ticket_id}.")
                    elif action == "new_message":
                        if "ticket_id" in data and "message" in data:
                            await self.broadcast_to_ticket(data["ticket_id"], data)
                            logging.info("Mensagem recebida e enviada via broadcast.")
                        else:
                            logging.warning("Mensagem de broadcast inválida.")
                    else:
                        logging.warning(f"Ação WebSocket não reconhecida: {action}")

                elif msg.type == web.WSMsgType.ERROR:
                    logging.error(f"Erro na conexão WebSocket: {ws.exception()}")
        finally:
            await self.unregister(ws)
            logging.info("Conexão WebSocket fechada")
        
        return ws
    
    async def handle_broadcast(self, request):
        """Manipula requisições HTTP POST para broadcast de mensagens."""
        try:
            data = await request.json()
            action = data.get('action')

            if not action:
                return web.Response(text="Ação não especificada", status=HTTPStatus.BAD_REQUEST)

            if action == 'new_message':
                if "ticket_id" in data and "message" in data:
                    await self.broadcast_to_ticket(data["ticket_id"], data)
                    return web.Response(text="OK", status=HTTPStatus.OK)
            elif action == 'delete_message':
                if "ticket_id" in data and "message_id" in data:
                    await self.broadcast_to_ticket(data["ticket_id"], data)
                    return web.Response(text="OK", status=HTTPStatus.OK)
            elif action == 'edit_message':
                if "ticket_id" in data and "message_id" in data and "content" in data:
                    await self.broadcast_to_ticket(data["ticket_id"], data)
                    return web.Response(text="OK", status=HTTPStatus.OK)
            elif action == 'close_chat':
                if "ticket_id" in data and "chat" in data:
                    await self.broadcast_to_ticket(data["ticket_id"], data)
                    return web.Response(text="OK", status=HTTPStatus.OK)
            elif action == 'form_chat':
                if "ticket_id" in data and "chat" in data:
                    await self.broadcast_to_ticket(data["ticket_id"], data)
                    return web.Response(text="OK", status=HTTPStatus.OK)
                
            return web.Response(text=f"Campos em falta para a ação '{action}'", status=HTTPStatus.BAD_REQUEST)
        except json.JSONDecodeError:
            return web.Response(text="JSON inválido", status=HTTPStatus.BAD_REQUEST)
        except Exception as e:
            logging.error(f"Erro ao processar broadcast: {str(e)}")
            return web.Response(text="Erro Interno do Servidor", status=HTTPStatus.INTERNAL_SERVER_ERROR)
    
    async def handle_health(self, request):
        """Responde a checagens de saúde com um status 200 OK."""
        return web.Response(text="OK", status=HTTPStatus.OK)

# --- FUNÇÃO PRINCIPAL PARA O SERVIDOR DE APLICAÇÃO ---
# A função 'create_app' deve ser assíncrona para ser compatível com o GunicornWebWorker.
async def create_app():
    server = WebSocketServer()
    return server.app
