<?php

namespace App\Bundles\SupportBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('support');

        $treeBuilder->getRootNode()
            ->children()
                // Opção booleana existente
                ->booleanNode('websocket_enabled')
                    ->info('Ativa ou desativa a funcionalidade de WebSocket no chat de suporte.')
                    ->defaultValue(true)
                ->end()
                ->scalarNode('websocket_host')
                    ->info('O hostname do servidor WebSocket')
                    ->isRequired() // Torna esta chave obrigatória
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('websocket_broadcast_url')
                    ->info('URL para onde as mensagens do WebSocket devem ser enviadas (geralmente um endpoint interno).')
                    ->isRequired()
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('vapid_public_key')
                    ->isRequired() // Torna esta chave obrigatória
                    ->cannotBeEmpty()
                    ->info('A chave VAPID pública para as notificações push.')
                ->end()
                ->scalarNode('vapid_private_key')
                    ->isRequired() // Torna esta chave obrigatória
                    ->cannotBeEmpty()
                    ->info('A chave VAPID privada para as notificações push.')
                ->end()

            ->end()
        ;

        return $treeBuilder;
    }
}
