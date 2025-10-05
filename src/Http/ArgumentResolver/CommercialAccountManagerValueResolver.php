<?php

namespace App\Http\ArgumentResolver;

use App\Bundles\Workspace\AppBusinessBundle\Entity\CommercialAccount;
use App\Bundles\Workspace\AppBusinessBundle\Repository\CommercialAccountRepository;
use App\Context\AccessContext;
use App\Exception\ResolverParamException;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * @deprecated Use WorkspaceProfileInterfaceValueResolver em vez de CommercialAccountManagerValueResolver.
 */
class CommercialAccountManagerValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;
    private const PARAM_KEY = 'business_id';

    public function __construct(
        private readonly CommercialAccountRepository $commercialAccountRepository,
        private readonly CommercialAccountValueResolverGuard $guard,
        private readonly LoggerInterface $logger
    ) {
        @trigger_error(
            sprintf('Class %s is deprecated, use %s instead.', 
                self::class, 
                \App\Http\ArgumentResolver\WorkspaceProfileInterfaceValueResolver::class
            ), 
            E_USER_DEPRECATED
        );
    }

    /**
     * @return iterable<CommercialAccount>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Verifica o typehint
        if ($argument->getType() !== CommercialAccount::class) {
            return [];
        }
        
        // Tenta obter o ID, usando 'business_id'
        $businessId = $request->attributes->get(self::PARAM_KEY);
        $failConfig = $this->getFailConfig($request, self::PARAM_KEY);

        // Aplica regras de acesso
        $context = $request->attributes->get('context');
        if (!$context || !in_array($context, [AccessContext::MANAGER, AccessContext::CLIENT], true)) {
            $this->logger->error('Contexto de acesso inválido ou ausente na rota.', [
                'context' => $context,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller'),
                'business_id' => $businessId
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Não conseguimos identificar o contexto de acesso para esta conta. Por favor, tente novamente ou entre em contato com o suporte.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? [],
                false,
                Response::HTTP_BAD_REQUEST
            );
        }

        // validar context para o resolver
        if ($context === AccessContext::CLIENT) {
            return [];
        }

        if (!$businessId || !is_numeric($businessId)) {
            $this->logger->warning('Parâmetro de rota inválido ou ausente para CommercialAccountManagerValueResolver.', [
                'param_key' => self::PARAM_KEY,
                'value' => $businessId,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller')
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Parâmetro de rota inválido ou ausente.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? []
            );
        }

        // Busca a conta comercial e lida com a falha
        $business = $this->commercialAccountRepository->find($businessId);
        if ($business === null) {
            $this->logger->warning('CommercialAccount não encontrada pelo CommercialAccountManagerValueResolver.', [
                'business_id' => $businessId,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller')
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                "Conta comercial não encontrada.",
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? [],
                false,
                Response::HTTP_NOT_FOUND
            );
        }

        $this->guard->assertAccessible(
            $business, 
            $context, 
            $failConfig['fail_route'] ?? null, 
            $failConfig['fail_params'] ?? []
        );

        yield $business;
    }

}
