<?php

namespace App\Bundles\SupportBundle\Service;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WebSocketNotifier
{
    private readonly bool $isEnabled;
    private readonly string $websocketBroadcastUrl;

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly LoggerInterface $logger,
        bool $isWebSocketEnabled,
        private readonly ParameterBagInterface $parameterBag
    ) {
        $this->isEnabled = $isWebSocketEnabled;
        $this->websocketBroadcastUrl = $this->parameterBag->get("support_websocket_broadcast_url");
    }

    public function notifyTicketStateChange(int $ticketId, array $chatData): bool
    {
        $payload = [
            'action' => 'form_chat',
            'chat'    => $chatData,
            'ticket_id' => $ticketId
        ];

        return $this->sendToWebSocket($payload);
    }

    public function notifyNewMessage(int $ticketId, array $messageData): bool
    {
        // Esta função continua a mesma
        $payload = [
            'action'    => 'new_message',
            'ticket_id' => $ticketId,
            'message'   => $messageData,
        ];
        return $this->sendToWebSocket($payload);
    }

    public function notifyEditMessage(int $ticketId, int $messageId, string $newContent): bool
    {
        $payload = [
            'action'     => 'edit_message',
            'ticket_id'  => $ticketId,
            'message_id' => $messageId,
            'content'    => $newContent,
        ];
        return $this->sendToWebSocket($payload);
    }

    public function notifyDeleteMessage(int $ticketId, int $messageId): bool
    {
        $payload = [
            'action'     => 'delete_message',
            'ticket_id'  => $ticketId,
            'message_id' => $messageId,
        ];
        return $this->sendToWebSocket($payload);
    }

    // Criamos um método privado para evitar a repetição de código
    private function sendToWebSocket(array $payload): bool
    {
        // Se a funcionalidade estiver desativada, sai imediatamente.
        if (!$this->isEnabled) {
            $this->logger->info('Notificação WebSocket ignorada porque a funcionalidade está desativada.');
            return true;
        }

        try {
            $response = $this->client->request('POST', $this->websocketBroadcastUrl, [
                'json' => $payload, // Agora enviamos o payload completo
                'timeout' => 2.5,
            ]);

            return $response->getStatusCode() === 200;

        } catch (TransportExceptionInterface $e) {
            // Este é o erro mais comum: falha ao conectar.
            // Ex: O servidor Python não está rodando, firewall, porta errada.
            $this->logger->critical('Falha de transporte ao conectar com o servidor WebSocket interno.', [
                'error' => $e->getMessage(),
                'url' => $this->websocketBroadcastUrl,
            ]);
            return false;
        } catch (\Exception $e) {
            // Pega qualquer outra exceção que o HttpClient possa lançar (4xx, 5xx, etc.)
            $this->logger->error('Erro inesperado ao notificar o servidor WebSocket.', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            return false;
        }
    }
}