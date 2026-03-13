<?php

namespace App\Bundles\Core\Contracts\Workspace\Validator;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Entity\PaymentMethods;

interface WorkspacePaymentValidatorInterface
{
    /**
     * @param PaymentMethods $targetSettings As novas configurações que o gestor quer salvar
     * @throws \DomainException Caso a mudança deixe o Workspace em estado inválido para plugins ativos
     */
    public function validate(WorkspaceProfile $profile, PaymentMethods $targetSettings): void;
}