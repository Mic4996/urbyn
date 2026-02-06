<?php

namespace App\Bundles\Core\Exception\Platform;

use App\Bundles\Core\Contracts\Platform\PluginClientExceptionInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;

abstract class AbstractPluginException extends \DomainException implements PluginClientExceptionInterface 
{
    public function __construct(
        private WorkspaceProfile $profile,
        string $message = ""
    ) {
        parent::__construct($message);
    }

    public function getWorkspace(): WorkspaceProfile {
        return $this->profile;
    }

    public function getRedirectRoute(): ?string { 
        return $this->profile->getRoutePrefix() . '.client.index'; 
    }

    public function getRedirectParams(): array { 
        return ['workspace_profile_slug' => $this->profile->getSlug()]; 
    }

    public function isAutoRedirect(): bool { return true; }
}