<?php

//namespace App\Core\Registry;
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










    /**
     * Tenta resolver o perfil de workspace para o usuário logado com base em sua assinatura.
     *
     * @return WorkspaceProfileInterface|null O perfil de workspace encontrado ou null.
     */
/*     public function resolveForCurrentUser(): ?WorkspaceProfileInterface
    {
        $resolver = $this->resolveResolver();
        if (!$resolver) {
            return null;
        }

        $user = $this->userContext->getUser();
        
        $this->logger->info(sprintf('Resolver "%s" encontrado para o usuário %d. Tentando resolver perfil.', get_class($resolver), $user->getId()));
        return $resolver->resolve($user);
    } */

    /**
     * Retorna o nome da rota do workspace para o usuário logado, com base no seu tipo de assinatura.
     *
     * @return string|null O nome da rota ou null se não houver um perfil de workspace aplicável.
     */
/*     public function getWorkspaceRoute(): ?string
    {
        $resolver = $this->resolveResolver();
        if (!$resolver) {
            return null;
        }
        
        return $resolver->getDashboardRoute();
    }
     */
    /**
     * Retorna o produto associado à assinatura do usuário logado.
     */
/*     public function getProduct(): ?Product
    {
        $product = $this->resolveProduct();
        if (!$product) {
            $this->logger->info('Nenhum usuário logado ou produto associado.');
        }

        return $product;
    }
 */

    
    /**
     * Resolve o produto do usuário logado e lida com validações.
     */
/*     private function resolveProduct(): ?Product
    {
        $user = $this->userContext->getUser();
        if (!$user) {
            return null;
        }
        
        $userSubscription = $this->userContext->getSubscription();
        if (!$userSubscription || !$userSubscription->getProduct()) {
            return null;
        }
        
        return $userSubscription->getProduct();
    } */

    // Resolver pelo handle commercial
    /* public function resolveByHandle(string $handle): ?WorkspaceProfileInterface
    {
        foreach ($this->resolversMap as $resolver) {
            if ($resolver->supportsCommercialHandle($commercialHandle)) {
                return $resolver->resolveByCommercialHandle($commercialHandle);
            }
        }

        $this->logger->warning(sprintf('Nenhum resolver de perfil de workspace encontrado para o handle comercial: %s.', $commercialHandle));

        return null;
    } */
    
    /**
     * Resolve o resolver de perfil para o usuário logado e lida com validações.
     *
     * @return WorkspaceProfileResolverInterface|null
     */
/*     private function resolveResolver(): ?WorkspaceProfileResolverInterface
    {
        $product = $this->resolveProduct();
        if (!$product) {
            $this->logger->info('Nenhum produto associado ao usuário para resolver perfil.');
            return null;
        }

        $productProfileType = $product->getProductProfileType();
        if ($productProfileType === null) {
            $this->logger->warning(sprintf('Produto "%s" do usuário não possui um ProductProfileType definido.', $product->getName()));
            return null;
        }
        
        $resolver = $this->resolversMap[$productProfileType->value] ?? null;
        if (!$resolver) {
            $this->logger->warning(sprintf('Nenhum resolver encontrado para ProductProfileType: %s.', $productProfileType->value));
            return null;
        }

        return $resolver;
    } */
}