<?php

namespace App\Bundles\PluginsBundle\Plugin;

use App\Bundles\PluginsBundle\Contracts\PluginDataClearerInterface;
use App\Bundles\PluginsBundle\Contracts\PluginInterface;
use App\Bundles\PluginsBundle\Contracts\PluginNotifierInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use Doctrine\ORM\EntityManagerInterface;

class ChatbotPlugin implements PluginInterface, PluginDataClearerInterface, PluginNotifierInterface
{
    public function getIdentifier(): string
    {
        return 'chatbot';
    }

    public function getName(): string
    {
        return 'Assistente Virtual (Chatbot)';
    }

    public function getDescription(): string
    {
        return 'Adiciona um chatbot personalizável para atendimento automático aos seus clientes.';
    }

    public function getUnitAmount(): int
    {
        return 2500; // R$ 25,00
    }

    /**
     * @return string[]
     */
    public function getFeatures(): array
    {
        return [
            'Configuração de respostas automáticas.',
            'Integração com o chat do site.',
            'Histórico de conversas.',
            'Análise de sentimentos.',
        ];
    }

    public function getType(): string
    {
        return 'commercial';
    }

    /**
     * @inheritDoc
     */
    public function clearPluginData(EntityManagerInterface $entityManager): void
    {
        /*
         * AQUI VAI A LÓGICA DE EXCLUSÃO DE DADOS DO PLUGIN.
         *
         * Exemplo: para um plugin de chatbot, você
         * deletaria as conversas salvas, configurações e agendamentos.
         *
         * Exemplo conceitual:
         *
         * // Encontrar e remover as configurações do chatbot
         * $settingsRepository = $entityManager->getRepository(App\Entity\ChatbotSettings::class);
         * $settings = $settingsRepository->findOneBy(['workspace' => 'id-do-workspace']);
         * if ($settings) {
         * $entityManager->remove($settings);
         * }
         *
         * // Encontrar e remover o histórico de conversas
         * $conversationRepository = $entityManager->getRepository(App\Entity\ChatbotConversation::class);
         * $conversations = $conversationRepository->findBy(['workspace' => 'id-do-workspace']);
         * foreach ($conversations as $conversation) {
         * $entityManager->remove($conversation);
         * }
         *
         * $entityManager->flush();
         */
    }

    /**
     * Retorna o nome da rota de gerenciamento do plugin.
     */
    public function getManagementRoute(): string
    {
        return 'plugin.chatbot_manager';
    }

    public function getNotificationsCount(WorkspaceProfileInterface $profile): int
    {
        return 10;
    }
}
