<?php

namespace App\Bundles\Core\Contracts\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Enum\ProfileType;

interface WorkspaceProfileResolverInterface
{
    public function supports(ProfileType $type): bool;
    public static function getSupportedType(): ProfileType;
    public function resolve(): ?WorkspaceProfile;
    public function resolveUrl(): string;
    public function resolveWizardUrl(): string;
}