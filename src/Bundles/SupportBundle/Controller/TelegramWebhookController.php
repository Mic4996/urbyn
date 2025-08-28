<?php

namespace App\Bundles\SupportBundle\Controller;

use App\Bundles\SupportBundle\Telegram\TelegramUpdateDispatcher;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class TelegramWebhookController extends AbstractController
{
    public function __construct(
        private readonly TelegramUpdateDispatcher $dispatcher,
        private readonly LoggerInterface $logger,
        private readonly string $telegramWebhookToken
    ) {}

    #[Route('/suporte/telegram/webhook/{token}', name: 'telegram_webhook', methods: ['POST'])]
    public function handleWebhook(string $token, Request $request): Response
    {
        // Validar o token de segurança
        if ($token !== $this->telegramWebhookToken) {
            $this->logger->warning('Tentativa de acesso ao webhook do Telegram com token inválido.');
            throw $this->createAccessDeniedException();
        }

        // Obter os dados
        $update = json_decode($request->getContent(), true);
        if (!$update) {
            $this->logger->error('Webhook do Telegram recebeu um payload vazio ou inválido.');
            return new Response('Invalid payload.', Response::HTTP_BAD_REQUEST);
        }

        $this->logger->info('Webhook do Telegram recebido.', ['update_id' => $update['update_id'] ?? null]);
        
        // Delegar todo o trabalho para o despachante
        try {
            $this->dispatcher->dispatch($update);
        } catch (\Throwable $e) {
            // Um log de erro geral para apanhar exceções inesperadas nos handlers
            $this->logger->critical('Erro não apanhado ao processar o update do Telegram.', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
        }
        // Retorna um OK para o Telegram para que ele não continue a reenviar o update.
        return new Response('OK', Response::HTTP_OK);
    }
}