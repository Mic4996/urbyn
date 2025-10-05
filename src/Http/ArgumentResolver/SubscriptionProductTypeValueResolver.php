<?php

namespace App\Http\ArgumentResolver;

use App\Context\AccessContext;
use App\Enum\ProductType;
use App\Exception\ResolverParamException;
use App\Provider\SubscriptionProvider;
use App\Support\Router\RouteConfigTrait;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

class SubscriptionProductTypeValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;
    private const PARAM_KEY = 'product_type';

    public function __construct(
        private readonly SubscriptionProvider $subscriptionProvider,
        private readonly LoggerInterface $logger
    ) {}

    /**
     * @return iterable<ProductType>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Apenas verifique o typehint
        if ($argument->getType() !== ProductType::class) {
            return [];
        }

        $failConfig = $this->getFailConfig($request, self::PARAM_KEY);

        $productType = $request->attributes->get(self::PARAM_KEY);
        if (!$productType || ProductType::tryFrom($productType) === null) {
            $this->logger->warning('Parâmetro de rota inválido ou ausente para SubscriptionProductTypeValueResolver.', [
                'param_key' => self::PARAM_KEY,
                'value' => $productType,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller')
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Parâmetro de rota para o tipo de produto inválido ou ausente.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? []
            );
        }

        // Aplica regras de acesso
        $context = $request->attributes->get('context');
        if (!$context || !in_array($context, [AccessContext::MANAGER, AccessContext::CLIENT], true)) {
            $this->logger->error('Contexto de acesso inválido ou ausente na rota.', [
                'context' => $context,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller'),
                'product_type' => $productType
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

        $subscriptionProductType = $this->subscriptionProvider->getProductType();
        if ($subscriptionProductType === null || $subscriptionProductType !== ProductType::tryFrom($productType)) {
            $this->logger->warning('A assinatura do usuário não permite acesso ao tipo de produto solicitado.', [
                'param_key' => self::PARAM_KEY,
                'value' => $productType,
                'route' => $request->attributes->get('_route'),
                'controller' => $request->attributes->get('_controller')
            ]);
            throw new ResolverParamException(
                self::PARAM_KEY,
                'Sua assinatura atual não permite acesso a este tipo de produto. Por favor, verifique sua assinatura ou entre em contato com o suporte.',
                $failConfig['fail_route'] ?? null,
                $failConfig['fail_params'] ?? []
            );
        }

        yield $subscriptionProductType;
    }
}
