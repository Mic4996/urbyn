<?php

namespace App\Bundles\SupportBundle\Service;

use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Serviço responsável por toda a comunicação com a API de Bots do Telegram.
 */
class TelegramNotifier
{
    private const API_BASE_URL = 'https://api.telegram.org/bot';

    public function __construct(
        private readonly HttpClientInterface $client,
        private readonly string $botToken // Este token será injetado pelo Symfony
    ) {}

    /**
     * Envia uma mensagem de texto simples para um chat específico.
     */
    public function sendMessage(string $chatId, string $text): void
    {
        $this->client->request('POST', $this->buildUrl('sendMessage'), [
            'json' => [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
            ],
        ]);
    }

    /**
     * Apaga uma mensagem específica no chat do Telegram.
     *
     * @param int $chatId O ID do chat.
     * @param int $messageId O ID da mensagem a ser apagada.
     * @return bool Retorna true em caso de sucesso.
     */
    public function deleteMessage(int $chatId, int $messageId): bool
    {
        try {
            $response = $this->client->request('POST', $this->buildUrl('deleteMessage'), [
                'json' => [
                    'chat_id' => $chatId,
                    'message_id' => $messageId,
                ]
            ]);

            // A API do Telegram retorna true no corpo da resposta em caso de sucesso.
            return $response->getStatusCode() === 200;

        } catch (\Exception $e) {
            // Apenas regista o erro, não quebra a aplicação
            // Você pode querer injetar o LoggerInterface aqui no futuro para um log mais robusto.
            error_log('Falha ao apagar a mensagem no Telegram: ' . $e->getMessage());
            return false;
        }
    }


    /**
     * Envia uma mensagem com botões inline (InlineKeyboardMarkup).
     * Retorna a resposta da API para que possamos obter o message_id.
     */
    public function sendMessageWithButtons(string $chatId, string $text, array $inlineKeyboard): array
    {
        $response = $this->client->request('POST', $this->buildUrl('sendMessage'), [
            'json' => [
                'chat_id' => $chatId,
                'text' => $text,
                'parse_mode' => 'Markdown',
                'reply_markup' => [
                    'inline_keyboard' => $inlineKeyboard,
                ],
            ],
        ]);

        // Retornamos a resposta completa para que o chamador possa extrair o ID da mensagem
        return $response->toArray(false);
    }

    /**
     * Edita o texto de uma mensagem já existente no Telegram.
     * Usado para atualizar a notificação para "Ticket Assumido".
     */
/*     public function editMessage(string $chatId, string $messageId, string $newText): void
    {
        $this->client->request('POST', $this->buildUrl('editMessageText'), [
            'json' => [
                'chat_id' => $chatId,
                'message_id' => $messageId,
                'text' => $newText,
                'parse_mode' => 'Markdown',
                'reply_markup' => [
                    'inline_keyboard' => []
                ]
            ],
        ]);
    } */

    /**
     * Edita uma mensagem existente no Telegram.
     * Este método pode editar o texto, os botões (reply_markup), ou ambos.
     *
     * @param int $chatId O ID do chat.
     * @param int $messageId O ID da mensagem a ser editada.
     * @param string|null $newText O novo texto da mensagem. Se null, o texto atual é mantido.
     * @param array|null $inlineKeyboard O novo teclado de botões. Se null, o teclado atual é mantido. Para remover os botões, passe um array vazio [].
     * @return array A resposta da API do Telegram.
     */
    public function editMessage(int $chatId, int $messageId, ?string $newText = null, ?array $inlineKeyboard = null): array
    {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
        ];

        // Adiciona o novo texto apenas se ele for fornecido
        if ($newText !== null) {
            $payload['text'] = $newText;
            $payload['parse_mode'] = 'Markdown';
        }

        // Adiciona o novo teclado de botões apenas se ele for fornecido
        // Se um array vazio [] for passado, ele irá remover os botões existentes.
        if ($inlineKeyboard !== null) {
            $payload['reply_markup'] = json_encode(['inline_keyboard' => $inlineKeyboard]);
        }

        $response = $this->client->request('POST', $this->buildUrl('editMessageText'), ['json' => $payload]);

        return $response->toArray(false);
    }

    public function answerCallbackQuery(string $callbackQueryId, string $text, bool $showAlert = false): void
    {
        $this->client->request('POST', $this->buildUrl('answerCallbackQuery'), [
            'json' => [
                'callback_query_id' => $callbackQueryId,
                'text' => $text,
                'show_alert' => $showAlert,
            ],
        ]);
    }

    /**
     * Helper para construir a URL completa da API.
     */
    private function buildUrl(string $method): string
    {
        return self::API_BASE_URL . $this->botToken . '/' . $method;
    }
}