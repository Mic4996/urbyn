<?php

namespace App\Bundles\Core\Contracts\Workspace;

use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Entity\User;

/**
 * Interface para serviços que resolvem qual perfil de workspace (ex: comercial, afiliado)
 * um usuário possui, com base no tipo de perfil do produto assinado.
 */
interface WorkspaceProfileResolverInterface
{
    /**
     * Verifica se este resolver suporta um determinado tipo de perfil de produto.
     */
    public function supportsType(PlanProfileType $type): bool;

    /**
     * Resolve e retorna o perfil de workspace para o usuário fornecido.
     * Retorna null se nenhum perfil correspondente for encontrado.
     */
    public function resolve(User $user): ?WorkspaceProfileInterface;

    /**
     * Retorna o nome da rota do dashboard para o perfil de workspace.
     */
    public function getManagerRouteName(): string;

    /**
     * Retorna os parâmetros necessários para gerar a rota do painel.
     */
    public function getManagerRouteParams(WorkspaceProfileInterface $profile): array;

    /**
     * Retorna o nome da rota para criação do perfil de workspace.
     */
    public function getCreationRouteName(): string;

}