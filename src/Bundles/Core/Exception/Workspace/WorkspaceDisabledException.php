<?php

namespace App\Bundles\Core\Exception\Workspace;

use App\Bundles\Core\Contracts\Platform\PluginClientExceptionInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

class WorkspaceDisabledException extends \DomainException implements PluginClientExceptionInterface 
{
    public function __construct(
        private WorkspaceProfile $profile,
        string $message = "Este perfil está temporariamente desativado."
    ) {
        parent::__construct($message);
    }

    public function getWorkspace(): WorkspaceProfile {
        return $this->profile;
    }

    public function getRedirectRoute(): ?string { 
        // Mantém o usuário no perfil, onde ele verá o status e a mensagem do gestor
        return $this->profile->getRoutePrefix() . '.client.index'; 
    }

    public function getRedirectParams(): array { 
        return ['workspace_profile_slug' => $this->profile->getSlug()]; 
    }

    public function getStatusCode(): int { return 403; }
    
    public function isAutoRedirect(): bool { return true; }
}