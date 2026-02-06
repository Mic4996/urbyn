<?php

namespace App\Bundles\Core\Registry\Workspace;

use App\Bundles\PaymentBundle\Enum\PlanProfileType;
use App\Bundles\Core\Contracts\Workspace\WorkspaceProfileResolverInterface;
use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

class WorkspaceProfileResolverRegistry
{
    /** @var array<string, WorkspaceProfileResolverInterface> */
    private array $resolversMap = [];

    public function __construct(
        #[AutowireIterator(tag: 'app.workspace_profile_resolver')]
        private iterable $resolvers
    ) {
        $this->buildResolversMap();
    }

    /**
     * Retorna o resolver para o tipo, permitindo chamar qualquer método dele.
     */
    public function get(PlanProfileType $type): ?WorkspaceProfileResolverInterface
    {
        return $this->resolversMap[$type->value] ?? null;
    }

    public function supports(PlanProfileType $type): bool
    {
        return isset($this->resolversMap[$type->value]);
    }

    // Atalhos práticos se você quiser manter a interface limpa no Provider
    public function resolve(PlanProfileType $type): ?WorkspaceProfile
    {
        return $this->get($type)?->resolve();
    }

    public function resolveUrl(PlanProfileType $type): ?string
    {
        return $this->get($type)?->resolveUrl();
    }

    public function resolveWizardUrl(PlanProfileType $type): ?string
    {
        return $this->get($type)?->resolveWizardUrl();
    }

    private function buildResolversMap(): void
    {
        foreach ($this->resolvers as $resolver) {
            $this->resolversMap[$resolver::getSupportedType()->value] = $resolver;
        }
    }
}