<?php

namespace App\Bundles\Core\Http\ArgumentResolver;

use App\Bundles\Core\Entity\Workspace\WorkspaceProfile;
use App\Bundles\Core\Http\Resolver\AbstractHttpArgumentResolver;
use App\Bundles\Core\Repository\Workspace\WorkspaceProfileRepository;
use App\Context\AccessContext;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class WorkspaceProfileClientValueResolver extends AbstractHttpArgumentResolver implements ValueResolverInterface
{
    use RouteConfigTrait;

    public function __construct(
        private readonly WorkspaceProfileRepository $repository,
        LoggerInterface $logger
    ) {
        parent::__construct($logger);
    }

    public function supports(ArgumentMetadata $argument): bool
    {
        $type = $argument->getType();
        return $type === WorkspaceProfile::class || is_subclass_of($type, WorkspaceProfile::class);
    }

    /**
     * @return iterable<WorkspaceProfile>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable 
    {
        if (!$this->supports($argument)) {
            return [];
        }

        $slug = $this->createIdentifier($request, ['workspace_profile_slug']);
        if ($slug->isEmpty()) {
            return [];
        }

        $context = $request->attributes->get('context');
        if (!$this->isValidContext($context)) {
            $this->fail(
                'Contexto de acesso inválido ou ausente.',
                $slug,
                $request,
                $this->getFailConfig($request, $slug->getKey()),
                Response::HTTP_BAD_REQUEST
            );
        }

        // MANAGER não é resolvido por este resolver
        if ($context === AccessContext::MANAGER) {
            return [];
        }

        // Busca pelo 'slug'
        $profile = $this->repository->findOneBy([
            'slug' => $slug->getValue()
        ]);

        if (!$profile) {
            // Se não achou o perfil 404
            $this->fail(
                sprintf('Perfil "%s" não encontrado.', $slug->getValue()),
                $slug,
                $request,
                $this->getFailConfig($request, $slug->getKey()),
                Response::HTTP_NOT_FOUND
            );
        }

        yield $profile;
    }
}