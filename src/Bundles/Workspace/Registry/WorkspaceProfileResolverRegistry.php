<?php

namespace App\Bundles\Workspace\Registry;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileResolverInterface;
use App\Context\UserContext;
use App\Enum\ProductType;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Registra e gerencia os resolvers de perfil de workspace.
 * Permite encontrar o resolver correto para um tipo de perfil de produto.
 */
class WorkspaceProfileResolverRegistry
{
    /**
     * @var array<string, WorkspaceProfileResolverInterface>
     */
    private array $resolversMap = [];

    /**
     * @param iterable<WorkspaceProfileResolverInterface> $resolvers
     */
    public function __construct(
        #[AutowireIterator(tag: 'app.workspace_profile_resolver')]
        private iterable $resolvers,
        private readonly UserContext $userContext,
        private readonly LoggerInterface $logger
    ) {
        $this->buildResolversMap();
    }

    public function supportsType(ProductType $type): bool
    {
        return isset($this->resolversMap[$type->value]);
    }

    public function resolve(UserInterface $user, ProductType $type): ?WorkspaceProfileInterface
    {
        if (!isset($this->resolversMap[$type->value])) {
            $this->logger->warning(sprintf('Nenhum resolver de perfil de workspace registrado para o tipo de produto: %s.', $type->value));
            return null;
        }

        $resolver = $this->resolversMap[$type->value];

        return $resolver->resolve($user);
    }

    public function getCreationRouteName(ProductType $type): ?string
    {
        return $this->getResolverForType($type)->getCreationRouteName();
    }

    public function getManagerRouteName(ProductType $type): ?string
    {
        return $this->getResolverForType($type)->getManagerRouteName();
    }

    public function getManagerRouteParams(ProductType $type, WorkspaceProfileInterface $profile): array
    {
        return $this->getResolverForType($type)->getManagerRouteParams($profile);
    }
    
    /**
     * Retorna um resolver específico para um ProductType.
     *
     * @throws \InvalidArgumentException Se o tipo não for suportado.
     */
    public function getResolverForType(ProductType $type): WorkspaceProfileResolverInterface
    {
        if (!isset($this->resolversMap[$type->value])) {
            throw new \InvalidArgumentException(sprintf('Nenhum resolver de perfil de workspace registrado para o tipo: %s.', $type->value));
        }
        return $this->resolversMap[$type->value];
    }
    
    /**
     * Constrói o mapa de resolvers no construtor.
     */
    private function buildResolversMap(): void
    {
        foreach ($this->resolvers as $resolver) {
            if (!$resolver instanceof WorkspaceProfileResolverInterface) {
                $this->logger->warning(sprintf('Serviço com a tag "app.workspace_profile_resolver" não implementa a interface correta: %s.', get_class($resolver)));
                continue;
            }
            foreach (ProductType::cases() as $type) {
                if ($resolver->supportsType($type)) {
                    $this->resolversMap[$type->value] = $resolver;
                }
            }
        }
    }
}