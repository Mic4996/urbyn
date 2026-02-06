<?php

namespace App\Bundles\Core\Contracts\Workspace;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\PaymentBundle\Enum\PlanProfileType;

interface WorkspaceProfileResolverInterface
{
    public function supports(PlanProfileType $type): bool;
    public static function getSupportedType(): PlanProfileType;
    public function resolve(): ?WorkspaceProfile;
    public function resolveUrl(): string;
    public function resolveWizardUrl(): string;
}