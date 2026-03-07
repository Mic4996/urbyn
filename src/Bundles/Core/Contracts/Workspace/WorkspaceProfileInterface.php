<?php

namespace App\Bundles\Core\Contracts\Workspace;

use App\Bundles\PaymentBundle\Entity\Abstracts\AbstractConnectedAccount;
use App\Bundles\PaymentBundle\Entity\PaymentMethodSetting;
use App\Bundles\PaymentBundle\Enum\Gateway;
use App\Entity\User;
use App\Enum\ProfileType;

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

    public function getType(): ProfileType;

    public function getConnectedAccountByGateway(Gateway $gateway): ?AbstractConnectedAccount;
    public function getPaymentMethodSetting(): ?PaymentMethodSetting;

    /**
     * Retorna o prefixo da rota associado a este tipo de perfil.
     * Ex: 'wpc', 'wpa'
     */
    public function getRoutePrefix(): string;
}