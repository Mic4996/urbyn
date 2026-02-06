<?php

namespace App\Bundles\Core\Controller\Workspace\Trait;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Exception\Workspace\WorkspaceNotFoundException;
use App\Provider\WorkspaceProfileProvider;
use App\Provider\SubscriptionProvider;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

trait WorkspaceGuards
{
    /**
     * Retorna o perfil ativo apenas se a assinatura permitir o uso.
     */
    private function workspace(
        WorkspaceProfileProvider $wsProvider, 
        SubscriptionProvider $subProvider,
        ?string $requiredPlugin = null
    ): WorkspaceProfile {
        
        // Assinatura Ativa/Trial/PastDue
        if (!$subProvider->getDto()->isValid()) {
            throw new AccessDeniedHttpException('Sua assinatura não permite o acesso a este recurso.');
        }

        // Trava de Plugin (Opcional)
        if ($requiredPlugin && !$wsProvider->isPluginActive($requiredPlugin)) {
            throw new NotFoundHttpException(sprintf('O plugin "%s" não está ativo neste workspace.', $requiredPlugin));
        }

        // Resolução do Perfil
        $profile = $wsProvider->getProfile();
        if (!$profile) {
            throw new WorkspaceNotFoundException(
                'Perfil de Workspace não encontrado.', 
                $wsProvider->getWizardUrl()
            );
        }

        return $profile;
    }

    private function workspaceUrl(WorkspaceProfileProvider $wsProvider): string
    {
        return $wsProvider->getUrl();
    }
}