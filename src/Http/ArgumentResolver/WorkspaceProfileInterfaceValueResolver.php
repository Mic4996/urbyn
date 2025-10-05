<?php

namespace App\Http\ArgumentResolver;

use App\Bundles\Workspace\Contracts\WorkspaceProfileInterface;
use App\Context\AccessContext;
use App\Exception\ResolverParamException;
use App\Http\ParamIdentifier;
use App\Provider\WorkspaceProfileProvider;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class WorkspaceProfileInterfaceValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;

    public function __construct(
        private readonly WorkspaceProfileProvider $provider,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return iterable<WorkspaceProfileInterface>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        if ($argument->getType() !== WorkspaceProfileInterface::class) {
            return [];
        }

        $identifier = ParamIdentifier::fromRequest(
            $request,
            ['workspace_profile_id', 'workspace_product_type']
        );

        if ($identifier->isEmpty()) {
            return [];
        }

        $context = $request->attributes->get('context');
        if (!$this->isValidContext($context)) {
            $this->fail(
                'Contexto de acesso inválido ou ausente.',
                $identifier,
                $request,
                $this->getFailConfig($request, $identifier->getKey()),
                Response::HTTP_BAD_REQUEST
            );
        }

        // CLIENT não precisa resolver perfil
        if ($context === AccessContext::CLIENT) {
            return [];
        }

        $failConfig = $this->getFailConfig($request, $identifier->getKey());

        if ($identifier->isNumericId()) {
            yield $this->resolveByNumericId($identifier, $failConfig, $request);
            return;
        }

        if ($identifier->isStringId()) {
            yield $this->resolveByStringId($identifier, $failConfig, $request);
            return;
        }

        $this->fail(
            'Identificador de perfil inválido ou ausente.',
            $identifier,
            $request,
            $failConfig
        );
    }

    private function isValidContext(?string $context): bool
    {
        return in_array($context, [AccessContext::MANAGER, AccessContext::CLIENT], true);
    }

    private function resolveByNumericId(ParamIdentifier $identifier, array $failConfig, Request $request): WorkspaceProfileInterface
    {
        $profile = $this->provider->getProfile();

        if (!$profile || $profile->getId() !== (int)$identifier->getValue()) {
            $this->fail(
                'Perfil de workspace não encontrado para o usuário logado.',
                $identifier,
                $request,
                $failConfig,
                Response::HTTP_NOT_FOUND
            );
        }

        return $profile;
    }

    private function resolveByStringId(ParamIdentifier $identifier, array $failConfig, Request $request): WorkspaceProfileInterface
    {
        $profile = $this->provider->getProfile();
        $productType = $profile?->getType();

        if ($productType === null || $productType !== (string)$identifier->getValue()) {
            $this->fail(
                'Perfil de workspace não encontrado para o usuário logado.',
                $identifier,
                $request,
                $failConfig,
                Response::HTTP_NOT_FOUND
            );
        }

        return $profile;
    }

    private function fail(
        string $message,
        ParamIdentifier $identifier,
        Request $request,
        array $failConfig,
        int $statusCode = Response::HTTP_BAD_REQUEST
    ): never {
        $this->logger->warning($message, [
            'param_key'   => $identifier->getKey(),
            'param_value' => $identifier->getValue(),
            'route'       => $request->attributes->get('_route'),
            'controller'  => $request->attributes->get('_controller'),
        ]);

        throw new ResolverParamException(
            $identifier->getKey(),
            $message,
            $failConfig['fail_route'] ?? null,
            $failConfig['fail_params'] ?? [],
            false,
            $statusCode
        );
    }
}
