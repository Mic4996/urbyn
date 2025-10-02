<?php

namespace App\Bundles\PluginsBundle\ArgumentResolver\Booking;

use App\Bundles\PluginsBundle\Entity\Booking\BookableItem;
use App\Bundles\PluginsBundle\Repository\Booking\BookableItemRepository;
use App\Bundles\PluginsBundle\Security\Booking\BookableItemGuard;
use App\Exception\ResolverParamNotFoundException;
use App\Support\Router\RouteConfigTrait;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class BookableItemValueResolver implements ValueResolverInterface
{
    use RouteConfigTrait;
    private const PARAM_KEY = 'item_id';

    public function __construct(
        private readonly BookableItemRepository $bookableItemRepository,
        private readonly BookableItemGuard $guard
    ) {}

    /**
     * @return iterable<BookableItem>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): iterable
    {
        // Verifica o typehint
        if ($argument->getType() !== BookableItem::class) {
            return [];
        }

        // Tenta obter o ID, usando 'item_id'
        $itemId = $request->attributes->get(self::PARAM_KEY);

        if (!$itemId || !is_numeric($itemId)) {
            $this->throwNotFoundException(self::PARAM_KEY, 'Parâmetro de rota inválido ou ausente.');
        }

        // Busca o Item e lida com a falha
        $item = $this->bookableItemRepository->find($itemId);
        if ($item === null) {
            $this->throwResolverNotFoundException($request, self::PARAM_KEY, $itemId);
        }

        // Aplica regras de acesso
        $context = $request->attributes->get('context');
        if ($context === null) {
            $this->throwNotFoundException(self::PARAM_KEY, 'Contexto de acesso não definido para verificação de permissão.');
        }

        $failConfig = $this->getFailConfig($request, self::PARAM_KEY);
        $this->guard->assertAccessible(
            $item, 
            $context, 
            $failConfig['fail_route'] ?? null, 
            $failConfig['fail_params'] ?? []
        );

        yield $item;
    }

    /**
     * Lança NotFoundHttpException para erros gerais (ID ausente/inválido ou contexto).
     */
    private function throwNotFoundException(string $paramName, string $message): never
    {
        throw new NotFoundHttpException(
            sprintf("Erro no parâmetro de rota '%s': %s", $paramName, $message)
        );
    }

    /**
     * Lança ResolverParamNotFoundException se o item não for encontrado e houver uma rota de falha definida.
     * Caso contrário, lança NotFoundHttpException genérica.
     */
    private function throwResolverNotFoundException(Request $request, string $argumentName, int|string $itemId): never
    {
        $failConfig = $this->getFailConfig($request, $argumentName);
        $redirectRoute = $failConfig['fail_route'] ?? null;
        $redirectParams = $failConfig['fail_params'] ?? [];
        $errorMessage = sprintf("O item reservável com id '%s' não encontrado.", $itemId);

        if ($redirectRoute) {
            throw new ResolverParamNotFoundException($redirectRoute, $redirectParams, $errorMessage);
        }

        throw new NotFoundHttpException($errorMessage);
    }
}
