<?php

namespace App\Bundles\SupportBundle\Telegram;

use App\Bundles\SupportBundle\Telegram\Handler\CallbackQueryHandler;
use App\Bundles\SupportBundle\Telegram\Handler\EditedMessageHandler;
use App\Bundles\SupportBundle\Telegram\Handler\TextMessageHandler;
use App\Repository\ExternalIdRepository;
use App\Repository\UserRepository;
use Psr\Log\LoggerInterface;

class TelegramUpdateDispatcher
{
    public function __construct(
        private readonly LoggerInterface $logger,
        private readonly UserRepository $userRepository,
        private readonly ExternalIdRepository $externalIdRepository,
        private readonly CallbackQueryHandler $callbackQueryHandler,
        private readonly EditedMessageHandler $editedMessageHandler,
        private readonly TextMessageHandler $textMessageHaandler
    ) {}

    public function dispatch(array $update): void
    {
        // Enriquecer o `update` com a entidade do utilizador para não ter de a buscar em todos os handlers.
        $fromId = $update['message']['from']['id'] ?? $update['edited_message']['from']['id'] ?? $update['callback_query']['from']['id'] ?? null;
        if ($fromId) {

            $externalId = $this->externalIdRepository->findOneBy(
                ['provider' => 'telegram_chat'],
                ['identifier' => (string)$fromId]
            );
            if (!$externalId) {
                $this->logger->warning('Update recebido de um utilizador desconhecido.', ['telegramId' => $fromId]);
                return;
            }

            $userEntity = $externalId->getUser();
            if (!$userEntity) {
                $this->logger->warning('Update recebido de um utilizador do Telegram desconhecido.', ['telegramId' => $fromId]);
                return;
            }
            
            // Adicionamos a entidade ao payload para fácil acesso nos handlers
            if (isset($update['message'])) $update['message']['from']['user_entity'] = $userEntity;
            if (isset($update['edited_message'])) $update['edited_message']['from']['user_entity'] = $userEntity;
            if (isset($update['callback_query'])) $update['callback_query']['from']['user_entity'] = $userEntity;
        }

        // 2. Roteamento da Lógica
        if (isset($update['callback_query'])) {
            $this->logger->info('Despachando para CallbackQueryHandler.');
            $this->callbackQueryHandler->handle($update['callback_query']);
        } elseif (isset($update['edited_message'])) {
            $this->logger->info('Despachando para EditedMessageHandler.');
            $this->editedMessageHandler->handle($update['edited_message']);
        } elseif (isset($update['message']['text'])) {
            $this->logger->info('Despachando para TextMessageHaandler.');
            $this->textMessageHaandler->handle($update['message']);
        } else {
            $this->logger->info('Update recebido, mas nenhum handler corresponde.');
        }
    }
}
