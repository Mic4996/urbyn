<?php

namespace App\Enum;

/**
 * Define as chaves únicas para todas as features que podem ser associadas a um produto.
 * A chave (key) da entidade ProductFeature deve corresponder a um dos cases deste Enum.
 */
enum FeatureLookupKey: string
{
    case PLUGIN_STORE = 'plugin-store';
    case PREMIUM_SUPPORT = 'premium-support';

    /**
     * Retorna a label legível para a feature.
     */
    public function getLabel(): string
    {
        return match($this) {
            self::PLUGIN_STORE => "Loja de Plugins",
            self::PREMIUM_SUPPORT => "Suporte Premium"
        };
    }

    /**
     * Resolve e retorna o nome da rota para a página de gerenciamento do recurso no workspace.
     *
     * @return string O nome da rota (ex: 'workspace.plugins.store.index').
     */
    public function getManagementRoute(): string
    {
        return match($this) {
            self::PLUGIN_STORE => 'workspace.plugins.store.index',
            self::PREMIUM_SUPPORT => 'workspace.support.index',
        };
    }
}