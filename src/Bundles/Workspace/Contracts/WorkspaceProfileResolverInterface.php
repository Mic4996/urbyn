<?php

namespace App\Bundles\Workspace\Contracts;

use App\Entity\User;
use App\Enum\ProductProfileType;

/**
 * Interface para serviços que resolvem qual perfil de workspace (ex: comercial, afiliado)
 * um usuário possui, com base no tipo de perfil do produto assinado.
 */
interface WorkspaceProfileResolverInterface
{
    /**
     * Verifica se este resolver suporta um determinado tipo de perfil de produto.
     */
    public function supportsType(ProductProfileType $type): bool;

    /**
     * Resolve e retorna o perfil de workspace para o usuário fornecido.
     * Retorna null se nenhum perfil correspondente for encontrado.
     */
    public function resolve(User $user): ?WorkspaceProfileInterface;

    /**
     * Retorna o nome da rota do dashboard para o tipo de perfil de workspace suportado por este resolver.
     */
    public function getDashboardRoute(): string;
}