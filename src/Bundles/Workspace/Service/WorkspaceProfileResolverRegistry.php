<?php

namespace App\Bundles\Workspace\Service;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Bundles\Workspace\Contracts\WorkspaceProfileResolverInterface;
use App\Context\UserContext;
use App\Enum\ProductProfileType;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Psr\Log\LoggerInterface;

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
        #[AutowireIterator(tag: 'app.workspace_profile_resolver')] // Coleta todos os serviços com esta tag
        private iterable $resolvers,
        private readonly UserContext $userContext,
        private readonly LoggerInterface $logger
    ) {
        foreach ($this->resolvers as $resolver) {
            foreach (ProductProfileType::cases() as $type) {
                if ($resolver->supportsType($type)) {
                    $this->resolversMap[$type->value] = $resolver;
                    //$this->logger->info(sprintf('Resolver "%s" registrado para ProductProfileType: %s', get_class($resolver), $type->value));
                }
            }
        }
    }

    /**
     * Tenta resolver o perfil de workspace para o usuário logado com base em sua assinatura.
     *
     * @return WorkspaceProfileInterface|null O perfil de workspace encontrado ou null.
     */
    public function resolveForCurrentUser(): ?WorkspaceProfileInterface
    {
        $user = $this->userContext->getUser();
        if (!$user) {
            $this->logger->info('Nenhum usuário logado para resolver perfil de workspace.');
            return null;
        }

        $userSubscription = $this->userContext->getSubscription();
        if (!$userSubscription || !$userSubscription->getProduct()) {
            $this->logger->info(sprintf('Usuário %d não possui assinatura ou produto associado para resolver perfil de workspace.', $user->getId()));
            return null;
        }

        $productProfileType = $userSubscription->getProduct()->getProductProfileType();

        if ($productProfileType === null) {
            $this->logger->warning(sprintf('Produto "%s" do usuário %d não possui um ProductProfileType definido.', $userSubscription->getProduct()->getName(), $user->getId()));
            return null;
        }

        /** @var WorkspaceProfileResolverInterface|null $resolver */
        $resolver = $this->resolversMap[$productProfileType->value] ?? null;

        if (!$resolver) {
            $this->logger->warning(sprintf('Nenhum resolver encontrado para ProductProfileType: %s.', $productProfileType->value));
            return null;
        }

        $this->logger->info(sprintf('Resolver "%s" encontrado para ProductProfileType: %s. Tentando resolver perfil para usuário %d.', get_class($resolver), $productProfileType->value, $user->getId()));
        return $resolver->resolve($user);
    }

    /**
     * Retorna o nome da rota do dashboard para o usuário logado, com base no seu tipo de assinatura.
     *
     * @return string|null O nome da rota do dashboard ou null se não houver um perfil de workspace aplicável.
     */
    public function getDashboardRouteForCurrentUser(): ?string
    {

        $user = $this->userContext->getUser();
        if (!$user) {
            $this->logger->info('Nenhum usuário logado para determinar rota do dashboard.');
            return null;
        }

        $userSubscription = $this->userContext->getSubscription();
        if (!$userSubscription || !$userSubscription->getProduct()) {
            $this->logger->info(sprintf('Usuário %d não possui assinatura ou produto associado para determinar rota do dashboard.', $user->getId()));
            return null;
        }

        $productProfileType = $userSubscription->getProduct()->getProductProfileType();
        if ($productProfileType === null) {
            $this->logger->warning(sprintf('Produto "%s" do usuário %d não possui um ProductProfileType definido para determinar rota do dashboard.', $userSubscription->getProduct()->getName(), $user->getId()));
            return null;
        }

        /** @var WorkspaceProfileResolverInterface|null $resolver */
        $resolver = $this->resolversMap[$productProfileType->value] ?? null;

        if (!$resolver) {
            $this->logger->warning(sprintf('Nenhum resolver encontrado para ProductProfileType: %s para determinar rota do dashboard.', $productProfileType->value));
            return null;
        }

        return $resolver->getDashboardRoute();
    }

    /**
     * Retorna um resolver específico para um ProductProfileType.
     *
     * @throws \InvalidArgumentException Se o tipo não for suportado.
     */
    public function getResolverForType(ProductProfileType $type): WorkspaceProfileResolverInterface
    {
        if (!isset($this->resolversMap[$type->value])) {
            throw new \InvalidArgumentException(sprintf('Nenhum resolver de perfil de workspace registrado para o tipo: %s.', $type->value));
        }
        return $this->resolversMap[$type->value];
    }
}