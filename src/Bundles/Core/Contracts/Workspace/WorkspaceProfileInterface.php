<?php

namespace App\Bundles\Core\Contracts\Workspace;

use App\Entity\User;

/**
 * Interface para perfis de workspace (ex: perfil comercial, perfil de afiliado).
 * Garante que qualquer perfil de workspace possa ser identificado e associado a um usuário.
 */
interface WorkspaceProfileInterface
{
    /**
     * Retorna o ID único do perfil de workspace.
     */
    public function getId(): ?int;

    /**
     * Retorna o usuário associado a este perfil de workspace.
     */
    public function getUser(): User;

    /**
     * Retorna o nome de exibição do perfil (ex: nome da empresa, nome do afiliado).
     */
    public function getName(): string;

    public function getType(): string;

    /**
     * Retorna o prefixo da rota associado a este tipo de perfil.
     * Ex: 'commercial_manager', 'affiliate_manager'
     */
    public function getRoutePrefix(): string;
}