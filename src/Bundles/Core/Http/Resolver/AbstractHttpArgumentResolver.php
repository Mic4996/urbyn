<?php

namespace App\Bundles\Core\Http\Resolver;

use App\Bundles\Core\Http\Contracts\HttpArgumentResolverInterface;
use App\Bundles\Core\Http\ParamIdentifier;
use App\Context\AccessContext;
use App\Support\Router\RouteConfigTrait;
use App\Exception\ResolverParamException;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;

/**
 * Classe base abstrata para padronizar resolvers de argumentos HTTP.
 *
 * Fornece utilitários comuns como:
 * - Criação e validação de ParamIdentifier
 * - Validação de contexto
 * - Tratamento padronizado de falhas com logging e exceções
 */
abstract class AbstractHttpArgumentResolver implements HttpArgumentResolverInterface
{
    use RouteConfigTrait;

    public function __construct(
        protected readonly LoggerInterface $logger
    ) {}

    /**
     * Verifica se este resolver suporta o argumento especificado.
     * Deve ser sobrescrito pelas classes filhas.
     */
    abstract public function supports(ArgumentMetadata $argument): bool;

    /**
     * Cria e valida um ParamIdentifier a partir de chaves possíveis.
     */
    public function createIdentifier(Request $request, array $possibleKeys): ParamIdentifier
    {
        return ParamIdentifier::fromRequest($request, $possibleKeys);
    }

    /**
     * Verifica se o contexto informado é válido para o resolver.
     */
    public function isValidContext(?string $context): bool
    {
        return in_array($context, [AccessContext::MANAGER, AccessContext::CLIENT], true);
    }

    /**
     * Lança uma exceção padronizada e registra no logger.
     *
     * @throws ResolverParamException
     */
    public function fail(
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
            'status'      => $statusCode,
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
